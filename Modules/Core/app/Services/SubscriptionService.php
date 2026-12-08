<?php

namespace Modules\Core\Services;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use LogicException;
use Modules\Core\Models\Account;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Plan;
use Modules\Core\Models\Setting;
use Modules\Core\Models\Subscription;
use Modules\Core\Models\Tenant;
use Throwable;

class SubscriptionService
{
    public function createUser(Tenant $tenant, Account $actor, Closure $operation): mixed
    {
        $actor->assertApplicationContext();

        if (! Tenant::current()?->is($tenant)) {
            throw new AuthorizationException;
        }

        return (new Subscription)->getConnection()->transaction(function () use ($tenant, $operation): mixed {
            $subscription = Subscription::with('plan')->where('tenant_id', $tenant->getKey())->lockForUpdate()->first();

            if (! $subscription?->isUsable()) {
                throw new AuthorizationException('An active subscription is required to add an account.');
            }

            $userModel = Account::modelForProvider('users');
            if (! $subscription->canAddUser($userModel::count())) {
                throw ValidationException::withMessages(['account' => 'The plan account limit has been reached. Contact the platform administrator to change your plan.']);
            }

            // Keep the quota lock until the tenant account transaction finishes.
            return $operation();
        }, 1);
    }

    public function save(Account $actor, ?Model $record, array $values): Model
    {
        if ($record !== null && ! $record instanceof Subscription) {
            throw new AuthorizationException;
        }

        Gate::forUser($actor)->authorize($record?->exists ? 'update' : 'create', $record?->exists ? $record : Subscription::class);
        $startDate = isset($values['starts_at'])
            ? CarbonImmutable::parse($values['starts_at'], config('app.timezone'))->startOfDay()
            : null;


        try {
            return (new Subscription)->getConnection()->transaction(function () use ($actor, $record, $values, $startDate): Subscription {

                $tenantId = $record?->exists ? $record->tenant_id : $values['tenant_id'];
                $tenant = Tenant::whereKey($tenantId)->lockForUpdate()->firstOrFail();

                if ($tenant->status === Tenant::STATUS_DELETING) {
                    throw new LogicException('A deleting tenant cannot change its subscription.');
                }

                $subscription = Subscription::where('tenant_id', $tenant->getKey())->lockForUpdate()->first();

                if (! $record?->exists && $subscription !== null) {
                    throw ValidationException::withMessages(['tenant_id' => 'This tenant already has a subscription. Edit its existing subscription.']);
                }

                if ($record?->exists && ($subscription === null || ! $subscription->is($record))) {
                    throw (new ModelNotFoundException)->setModel(Subscription::class, [$record->getKey()]);
                }

                $subscription ??= new Subscription(['tenant_id' => $tenant->getKey()]);
                Gate::forUser($actor)->authorize($subscription->exists ? 'update' : 'create', $subscription->exists ? $subscription : Subscription::class);
                $isExistingSubscription = $subscription->exists;

                if (array_key_exists('invoice_generation_days_before', $values)) {
                    $leadDays = $values['invoice_generation_days_before'];
                    $subscription->invoice_generation_days_before = $leadDays === null || $leadDays === ''
                        ? null
                        : (int) $leadDays;
                }

                $planId = $values['plan_id'] ?? $subscription->plan_id;
                $plan = Plan::whereKey($planId)->lockForUpdate()->firstOrFail();
                $changedPlan = $subscription->exists && (int) $subscription->plan_id !== (int) $plan->getKey();
                $renewal = $values['renewal'] ?? null;
                $restart = $subscription->exists && in_array($subscription->status, [Subscription::STATUS_CANCELLED, Subscription::STATUS_EXPIRED], true) && $renewal === 'renew';
                $startDateChanged = $isExistingSubscription
                    && $startDate !== null
                    && $subscription->starts_at?->toDateString() !== $startDate->toDateString();

                if ($isExistingSubscription && $startDate !== null) {
                    $currentPeriodHasInvoice = $subscription->current_period_starts_at !== null
                        && $subscription->current_period_ends_at !== null
                        && $subscription->invoices()
                            ->where('period_start', $subscription->current_period_starts_at)
                            ->where('period_end', $subscription->current_period_ends_at)
                            ->exists();

                    if ($startDateChanged && $currentPeriodHasInvoice) {
                        throw ValidationException::withMessages([
                            'starts_at' => 'The current billing period cannot be changed while it has an invoice.',
                        ]);
                    }

                    $periodAnchor = clone $subscription;
                    $periodAnchor->starts_at = $startDate;
                    $periodAnchor->billing_interval = $plan->billing_interval;
                    $newPeriodEnd = $periodAnchor->periodEnd($startDate);
                    $periodNeedsRecalculation = $subscription->current_period_starts_at?->toDateString() !== $startDate->toDateString()
                        || $subscription->current_period_ends_at?->toDateString() !== $newPeriodEnd->toDateString();
                    $shouldRecalculatePeriod = $startDateChanged || (! $currentPeriodHasInvoice && $periodNeedsRecalculation);

                    if ($shouldRecalculatePeriod) {
                        $targetPeriodHasInvoice = $subscription->invoices()
                            ->where('period_start', $startDate)
                            ->where('period_end', $newPeriodEnd)
                            ->exists();

                        if ($targetPeriodHasInvoice) {
                            throw ValidationException::withMessages([
                                'starts_at' => 'An invoice already exists for the selected billing period.',
                            ]);
                        }

                        $subscription->starts_at = $startDate;
                        $subscription->billing_interval = $plan->billing_interval;

                        if (! $changedPlan && ! $restart) {
                            $subscription->current_period_starts_at = $startDate;
                            $subscription->current_period_ends_at = $newPeriodEnd;
                        }
                    }
                }

                if ($changedPlan && $subscription->isUsable() && $subscription->price_minor > 0) {
                    throw ValidationException::withMessages(['plan_id' => 'Change the plan after the current access period ends. Mid-period proration is not applied.']);
                }

                if ($changedPlan && $renewal === 'now') {
                    throw ValidationException::withMessages(['renewal' => 'Enable renewal when selecting a different plan.']);
                }

                if (! $subscription->exists || $changedPlan || $restart) {
                    if (! $plan->is_active) {
                        throw ValidationException::withMessages(['plan_id' => 'Select an active plan.']);
                    }

                    // if ($subscription->exists && $subscription->invoices()->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])->exists()) {
                    //     throw ValidationException::withMessages(['plan_id' => 'Resolve or void outstanding invoices before restarting or changing the plan.']);
                    // }

                    $this->start(
                        $subscription,
                        $plan,
                        $subscription->trial_ends_at === null,
                        ! $isExistingSubscription || $startDateChanged ? $startDate : null,
                    );
                }

                if ($renewal === 'now') {
                    if ($subscription->status !== Subscription::STATUS_CANCELLED) {
                        $subscription->ends_at = now();
                    }

                    $subscription->status = Subscription::STATUS_CANCELLED;
                    $subscription->cancel_at_period_end = false;
                } elseif ($renewal !== null) {
                    if ($subscription->status === Subscription::STATUS_CANCELLED) {
                        throw ValidationException::withMessages(['renewal' => 'Choose automatic renewal to restart a cancelled subscription.']);
                    }

                    $subscription->cancel_at_period_end = $renewal === 'period_end';
                }

                $subscription->save();

                return $subscription->load(['tenant:id,name', 'plan:id,name']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['tenant_id' => 'This tenant already has a subscription.']);
        }
    }

    public function formData(Account $actor, Model $record): array
    {
        if (! $record instanceof Subscription) {
            throw new AuthorizationException;
        }

        Gate::forUser($actor)->authorize($record->exists ? 'update' : 'create', $record->exists ? $record : Subscription::class);
        $plans = Plan::where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'name']);

        if ($record->exists && ! $plans->contains('id', $record->plan_id)) {
            $plans->push($record->plan);
        }

        $tenants = $record->exists ? collect() : Tenant::whereNotIn('id', Subscription::select('tenant_id'))
            ->orderBy('name')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'name']);
        $canViewSubscriptions = Gate::forUser($actor)->allows('viewAny', Subscription::class);
        $existingSubscriptions = collect();

        if (! $record->exists && $tenants->isEmpty() && $canViewSubscriptions) {
            $existingSubscriptions = Subscription::with(['tenant:id,name', 'plan:id,name'])
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'tenant_id', 'plan_id', 'status']);
        }

        return [
            'subscription' => $record,
            'plans' => $plans,
            'tenants' => $tenants,
            'hasEligibleTenants' => $record->exists || $tenants->isNotEmpty(),
            'hasPlans' => $plans->isNotEmpty(),
            'existingSubscriptions' => $existingSubscriptions,
            'subscriptionsUrl' => $canViewSubscriptions ? route('core.subscriptions.index') : null,
            'createPlanUrl' => Gate::forUser($actor)->allows('create', Plan::class)
                ? route('core.plans.create') : null,
            'renewal' => $record->status === Subscription::STATUS_CANCELLED ? 'now' : ($record->cancel_at_period_end ? 'period_end' : 'renew'),
            'statuses' => Subscription::STATUSES,
            'defaultStartDate' => now()->toDateString(),
            'globalLeadDays' => (int) (Setting::values('billing', 'central')['invoice_generation_days_before'] ?? 0),
        ];
    }

    public function enrollDefault(Tenant $tenant): Subscription
    {
        return $tenant->getConnection()->transaction(function () use ($tenant): Subscription {
            Tenant::whereKey($tenant->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $subscription = Subscription::where('tenant_id', $tenant->getKey())
                ->lockForUpdate()
                ->first();

            if ($subscription !== null) {
                return $subscription;
            }

            $plan = Plan::where('slug', config('billing.default_plan', 'starter'))
                ->lockForUpdate()
                ->first();

            if ($plan === null || ! $plan->is_active || $plan->price_minor !== 0) {
                throw ValidationException::withMessages(['subscription' => 'Configure an active free onboarding plan before enrolling tenants.']);
            }

            $subscription = new Subscription(['tenant_id' => $tenant->getKey()]);
            $this->start($subscription, $plan, false);

            return $subscription;
        }, 3);
    }

    public function activateFromInvoice(Subscription $subscription, Invoice $invoice): Subscription
    {
        return $subscription->getConnection()->transaction(function () use ($subscription, $invoice): Subscription {
            $record = Subscription::whereKey($subscription->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $paid = Invoice::whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $paid->subscription_id !== (int) $record->getKey() || $paid->status !== Invoice::STATUS_PAID
                || (int) $paid->paid_minor < (int) $paid->total_minor) {
                throw new LogicException('Subscription activation requires its settled invoice.');
            }

            if ($record->status === Subscription::STATUS_CANCELLED || $record->current_period_starts_at === null || $record->current_period_ends_at === null
                || ! $paid->period_start->equalTo($record->current_period_starts_at) || ! $paid->period_end->equalTo($record->current_period_ends_at)
                || $record->current_period_ends_at->endOfDay()->lessThan(now())) {
                return $record;
            }

            if ($paid->currency !== $record->currency || (int) $paid->total_minor !== $record->price_minor) {
                throw new LogicException('The settled invoice must match the current subscription price and currency.');
            }

            $record->status = Subscription::STATUS_ACTIVE;
            $record->ends_at = null;
            $record->save();

            return $record;
        }, 3);
    }

    public function syncDue(): array
    {
        $result = ['processed' => 0, 'generated' => 0, 'failed' => []];
        $today = today();
        $globalLeadDays = (int) (Setting::values('billing', 'central')['invoice_generation_days_before'] ?? 0);
        $maximumLeadDays = Subscription::MAX_INVOICE_GENERATION_DAYS;
        $invoiceTable = (new Invoice)->getTable();
        $subscriptionTable = (new Subscription)->getTable();

        $missingCurrentInvoices = Subscription::whereIn('status', [
            Subscription::STATUS_PENDING,
            Subscription::STATUS_PAST_DUE,
        ])
            ->where('price_minor', '>', 0)
            ->whereNotNull('current_period_starts_at')
            ->whereNotNull('current_period_ends_at')
            ->whereDoesntHave('invoices', fn (Builder $invoices) => $invoices
                ->whereColumn(
                    $invoiceTable.'.period_start',
                    $subscriptionTable.'.current_period_starts_at',
                )
                ->whereColumn(
                    $invoiceTable.'.period_end',
                    $subscriptionTable.'.current_period_ends_at',
                ));

        foreach ($missingCurrentInvoices->lazyById(100) as $subscription) {
            try {
                $invoice = app(InvoiceService::class)->forSubscription($subscription);
                $result['generated'] += $invoice->wasRecentlyCreated ? 1 : 0;
                if ($subscription->current_period_ends_at->endOfDay()->greaterThanOrEqualTo(now())) {
                    $result['processed']++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $result['failed'][] = $subscription->getKey();
            }
        }

        if ($globalLeadDays > 0 || Subscription::where('invoice_generation_days_before', '>', 0)->exists()) {
            $upcoming = Subscription::whereIn('status', [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE])
                ->where('price_minor', '>', 0)
                ->where('cancel_at_period_end', false)
                ->whereDate('current_period_ends_at', '>=', $today)
                ->whereDate('current_period_ends_at', '<=', $today->copy()->addDays($maximumLeadDays))
                ->whereDoesntHave('invoices', fn (Builder $invoices) => $invoices->whereColumn(
                    $invoiceTable.'.period_start',
                    $subscriptionTable.'.current_period_ends_at',
                ));

            foreach ($upcoming->lazyById(100) as $subscription) {
                $leadDays = $subscription->invoice_generation_days_before ?? $globalLeadDays;

                if ($leadDays < 1 || $subscription->current_period_ends_at->startOfDay()->isAfter($today->copy()->addDays($leadDays))) {
                    continue;
                }

                try {
                    $invoice = app(InvoiceService::class)->forUpcomingSubscription($subscription);
                    $result['generated'] += $invoice->wasRecentlyCreated ? 1 : 0;
                    $result['processed']++;
                } catch (Throwable $exception) {
                    report($exception);
                    $result['failed'][] = $subscription->getKey();
                }
            }
        }

        $query = Subscription::where(function (Builder $subscriptions) use ($today, $invoiceTable, $subscriptionTable): void {
            $subscriptions->where(function (Builder $periods) use ($today): void {
                $periods->whereIn('status', [
                    Subscription::STATUS_TRIALING,
                    Subscription::STATUS_ACTIVE,
                    Subscription::STATUS_PENDING,
                ])
                    ->whereDate('current_period_ends_at', '<', $today);
            })->orWhere(function (Builder $cancelledRenewals) use ($today): void {
                $cancelledRenewals->where('status', Subscription::STATUS_PAST_DUE)
                    ->where('cancel_at_period_end', true)
                    ->whereDate('current_period_ends_at', '<', $today);
            })->orWhere(function (Builder $unpaidSubscriptions) use ($today, $invoiceTable, $subscriptionTable): void {
                $unpaidSubscriptions->whereIn('status', [
                    Subscription::STATUS_PENDING,
                    Subscription::STATUS_PAST_DUE,
                ])
                    ->whereHas('invoices', fn (Builder $invoices) => $invoices
                        ->whereColumn(
                            $invoiceTable.'.period_start',
                            $subscriptionTable.'.current_period_starts_at',
                        )
                        ->whereColumn(
                            $invoiceTable.'.period_end',
                            $subscriptionTable.'.current_period_ends_at',
                        )
                        ->whereIn($invoiceTable.'.status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
                        ->whereDate($invoiceTable.'.due_at', '<', $today));
            });
        });

        foreach ($query->lazyById(100) as $subscription) {
            try {
                $result['generated'] += $this->sync($subscription);
                $result['processed']++;
            } catch (Throwable $exception) {
                report($exception);
                $result['failed'][] = $subscription->getKey();
            }
        }

        return $result;
    }

    private function start(Subscription $subscription, Plan $plan, bool $allowTrial, ?CarbonImmutable $startDate = null): void
    {
        $now = $startDate ?? now()->toImmutable()->startOfSecond();

        if ($startDate === null && $subscription->current_period_starts_at !== null && ! $now->isAfter($subscription->current_period_starts_at)) {
            $now = $subscription->current_period_starts_at->addSecond();
        }

        $subscription->plan_id = $plan->getKey();
        $subscription->price_minor = $plan->price_minor;
        $subscription->currency = $plan->currency;
        $subscription->billing_interval = $plan->billing_interval;
        $subscription->starts_at ??= $now;
        $onTrial = $allowTrial && $plan->trial_days > 0;

        if ($onTrial) {
            $subscription->trial_ends_at = $now->addDays($plan->trial_days);
        }

        $periodStart = $onTrial ? $now : $subscription->periodStartOnOrAfter($now);
        $subscription->current_period_starts_at = $periodStart;
        $subscription->current_period_ends_at = $onTrial
            ? $subscription->trial_ends_at
            : $subscription->periodEnd($periodStart);
        $subscription->status = $onTrial ? Subscription::STATUS_TRIALING : ($subscription->price_minor === 0 ? Subscription::STATUS_ACTIVE : Subscription::STATUS_PENDING);
        $subscription->ends_at = null;
        $subscription->cancel_at_period_end = false;
        $subscription->save();

        if ($subscription->price_minor > 0 && $subscription->status !== Subscription::STATUS_TRIALING) {
            app(InvoiceService::class)->forSubscription($subscription);
        }
    }

    private function sync(Subscription $subscription): int
    {
        return $subscription->getConnection()->transaction(function () use ($subscription): int {
            $record = Subscription::whereKey($subscription->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $expirationDate = $record->current_period_ends_at;

            if (in_array($record->status, [Subscription::STATUS_PENDING, Subscription::STATUS_PAST_DUE], true)) {
                $currentPeriodInvoice = $record->currentPeriodInvoice();

                if ($currentPeriodInvoice !== null
                    && in_array($currentPeriodInvoice->status, [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID], true)) {
                    $expirationDate = $currentPeriodInvoice->due_at ?? $record->current_period_starts_at;
                } else {
                    $expirationDate = $record->current_period_starts_at;
                }
            }

            if (! in_array($record->status, [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE, Subscription::STATUS_PENDING, Subscription::STATUS_PAST_DUE], true)
                || $expirationDate === null || $expirationDate->endOfDay()->greaterThanOrEqualTo(now())) {
                return 0;
            }

            if ($record->cancel_at_period_end || in_array($record->status, [Subscription::STATUS_PENDING, Subscription::STATUS_PAST_DUE], true)) {
                $record->status = $record->cancel_at_period_end ? Subscription::STATUS_CANCELLED : Subscription::STATUS_EXPIRED;
                $record->ends_at = $expirationDate;
                $record->save();

                return 0;
            }

            $wasTrial = $record->status === Subscription::STATUS_TRIALING;
            $nextPeriodStart = $record->current_period_ends_at;
            $scheduledInvoice = $record->invoices()
                ->where('period_start', $nextPeriodStart)
                ->where('status', '!=', Invoice::STATUS_VOID)
                ->orderByDesc('id')
                ->first(['id', 'period_end']);

            if ($scheduledInvoice === null) {
                $nextPeriodStart = $record->periodStartOnOrAfter($nextPeriodStart);
                $scheduledInvoice = $record->invoices()
                    ->where('period_start', $nextPeriodStart)
                    ->where('status', '!=', Invoice::STATUS_VOID)
                    ->orderByDesc('id')
                    ->first(['id', 'period_end']);
            }

            $record->current_period_starts_at = $nextPeriodStart;
            $record->current_period_ends_at = $scheduledInvoice?->period_end
                ?? $record->periodEnd($nextPeriodStart);

            if ($record->price_minor === 0) {
                while ($record->current_period_ends_at->endOfDay()->lessThan(now())) {
                    $record->current_period_starts_at = $record->periodStartOnOrAfter($record->current_period_ends_at);
                    $record->current_period_ends_at = $record->periodEnd($record->current_period_starts_at);
                }

                $record->status = Subscription::STATUS_ACTIVE;
            } else {
                $record->status = $wasTrial ? Subscription::STATUS_PENDING : Subscription::STATUS_PAST_DUE;
            }

            $record->save();

            if ($record->price_minor > 0) {
                $invoice = app(InvoiceService::class)->forSubscription($record);

                if ($invoice->status === Invoice::STATUS_PAID) {
                    $this->activateFromInvoice($record, $invoice);
                }

                return $invoice->wasRecentlyCreated ? 1 : 0;
            }

            return 0;
        }, 3);
    }
}
