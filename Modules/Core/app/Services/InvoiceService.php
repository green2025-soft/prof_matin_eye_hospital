<?php

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Helpers\Money;
use Modules\Core\Models\Account;
use Modules\Core\Models\Admin;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\InvoiceSequence;
use Modules\Core\Models\Payment;
use Modules\Core\Models\Setting;
use Modules\Core\Models\Subscription;
use Modules\Core\Models\Tenant;
use Modules\Core\Policies\BillingPolicy;

class InvoiceService
{
    public function save(Account $actor, ?Model $record, array $values): Invoice
    {
        return (new Invoice)->getConnection()->transaction(function () use ($actor, $record, $values): Invoice {
            $invoice = $record?->exists
                ? Invoice::whereKey($record->getKey())
                    ->lockForUpdate()
                    ->firstOrFail()
                : new Invoice;

            Gate::forUser($actor)->authorize(
                $invoice->exists ? 'update' : 'create',
                $invoice->exists ? $invoice : Invoice::class,
            );

            if ($invoice->exists) {
                if (! $invoice->canBeRevised() || $invoice->payments()->exists()) {
                    throw ValidationException::withMessages(['invoice' => 'Only unpaid manual invoices can be edited.']);
                }

                $activeCheckout = CheckoutAttempt::where('active_invoice_id', $invoice->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($activeCheckout !== null) {
                    throw ValidationException::withMessages(['invoice' => 'Resolve the active checkout before editing this invoice.']);
                }
            } else {
                $invoice->tenant_id = $values['tenant_id'];
                $tenant = Tenant::with('subscription')
                    ->findOrFail($values['tenant_id']);
                $invoice->currency = $tenant->subscription?->currency ?? ($this->billing()['currency'] ?? 'BDT');
            }

            $shouldIssue = $invoice->isDraft()
                && ($values['status'] ?? Invoice::STATUS_DRAFT) === Invoice::STATUS_ISSUED;

            if ($invoice->exists && $invoice->issued_at !== null
                && isset($values['status']) && $values['status'] !== $invoice->status) {
                throw ValidationException::withMessages(['status' => 'An issued invoice cannot be returned to draft.']);
            }

            $invoice->due_at = $values['due_at'] ?? null;
            $invoice->notes = $values['notes'] ?? null;
            $invoice->subtotal_minor = $invoice->total_minor = $values['total_minor'];
            if ($invoice->isDraft()) {
                $invoice->status = $shouldIssue
                    ? Invoice::STATUS_DRAFT
                    : ($values['status'] ?? Invoice::STATUS_DRAFT);
            }
            $invoice->save();

            $invoice->items()->delete();
            $invoice->items()->createMany($values['items']);

            if ($shouldIssue) {
                Gate::forUser($actor)->authorize('issue', $invoice);

                return $this->issueLocked($invoice);
            }

            return $invoice->load('items');
        }, 3);
    }

    public function delete(Account $actor, Model $record): void
    {
        if (! $record instanceof Invoice) {
            throw new AuthorizationException;
        }

        $record->locked(function (Invoice $invoice) use ($actor): void {
            Gate::forUser($actor)->authorize('delete', $invoice);

            if (! $invoice->canBeRevised() || $invoice->payments()->exists()) {
                throw ValidationException::withMessages(['invoice' => 'Only unpaid manual invoices without payments can be deleted.']);
            }

            $activeCheckout = CheckoutAttempt::where('active_invoice_id', $invoice->getKey())
                ->lockForUpdate()
                ->first();
            $hasCheckoutHistory = CheckoutAttempt::where('invoice_id', $invoice->getKey())->exists();

            if ($activeCheckout !== null || $hasCheckoutHistory) {
                throw ValidationException::withMessages(['invoice' => 'Resolve or retain this invoice because it has checkout history.']);
            }

            $invoice->items()->delete();
            $invoice->delete();
        });
    }

    public function changeDueDate(Account $actor, Model $record, string $dueAt): Invoice
    {
        if (! $record instanceof Invoice) {
            throw new AuthorizationException;
        }

        return $record->locked(function (Invoice $invoice) use ($actor, $dueAt): Invoice {
            Gate::forUser($actor)->authorize('updateDueDate', $invoice);
            $invoice->due_at = $dueAt;
            $invoice->save();

            return $invoice;
        });
    }

    public function forSubscription(Subscription $subscription): Invoice
    {
        return $this->subscriptionInvoice($subscription, false);
    }

    public function forUpcomingSubscription(Subscription $subscription): Invoice
    {
        return $this->subscriptionInvoice($subscription, true);
    }

    private function subscriptionInvoice(Subscription $subscription, bool $upcoming): Invoice
    {
        return $subscription->getConnection()->transaction(function () use ($subscription, $upcoming): Invoice {
            $current = Subscription::whereKey($subscription->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $requestedStart = $upcoming ? $current->current_period_ends_at : $current->current_period_starts_at;
            $requestedEnd = $upcoming && $requestedStart !== null
                ? $current->periodEnd($requestedStart)
                : $current->current_period_ends_at;

            if ($requestedStart === null || $requestedEnd === null || ! $requestedEnd->greaterThan($requestedStart)
                || $current->price_minor < 1 || $current->price_minor > Invoice::MAX_MINOR) {
                throw ValidationException::withMessages(['subscription' => 'Stage a valid paid subscription period before invoicing.']);
            }

            $existing = Invoice::where('subscription_id', $current->getKey())
                ->where('period_start', $requestedStart)
                ->where('period_end', $requestedEnd)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $start = $current->periodStartOnOrAfter($requestedStart);
            $end = $current->periodEnd($start);
            $existing = Invoice::where('subscription_id', $current->getKey())
                ->where('period_start', $start)
                ->where('period_end', $end)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! $upcoming) {
                    $current->current_period_starts_at = $start;
                    $current->current_period_ends_at = $end;
                    $current->save();
                }

                return $existing;
            }

            $allowedStatuses = $upcoming
                ? [Subscription::STATUS_TRIALING, Subscription::STATUS_ACTIVE]
                : [Subscription::STATUS_PENDING, Subscription::STATUS_PAST_DUE];
            if (! in_array($current->status, $allowedStatuses, true)
                || ($upcoming && ($current->cancel_at_period_end || $start->endOfDay()->lessThan(now())))) {
                throw ValidationException::withMessages(['subscription' => 'Only a staged unpaid period can create a subscription invoice.']);
            }

            if (! $upcoming) {
                $current->current_period_starts_at = $start;
                $current->current_period_ends_at = $end;
                $current->save();
            }

            $current->loadMissing('plan');
            $billingMonth = $start->format('F, Y');

            $invoice = new Invoice;
            $invoice->tenant_id = $current->tenant_id;
            $invoice->subscription_id = $current->getKey();
            $invoice->currency = $current->currency;
            $invoice->period_start = $start;
            $invoice->period_end = $end;
            $invoice->due_at = $start->toDateString();
            $invoice->subtotal_minor = $invoice->total_minor = $current->price_minor;
            $invoice->save();
            $invoice->items()->create([
                'description' => ($current->plan?->name ?? 'Subscription').' ('.ucfirst($current->billing_interval).' Bill for '.$billingMonth.')',
                'quantity' => 1,
                'unit_amount_minor' => $current->price_minor,
                'line_total_minor' => $current->price_minor,
                'position' => 0,
            ]);

            return $this->issueLocked($invoice);
        }, 3);
    }

    public function issue(Account $actor, Invoice $invoice): Invoice
    {
        Gate::forUser($actor)->authorize('issue', $invoice);

        return $invoice->locked(function (Invoice $current) use ($actor): Invoice {
            Gate::forUser($actor)->authorize('issue', $current);

            return $this->issueLocked($current);
        });
    }

    public function formData(Account $actor, Model $record): array
    {
        if (! $record instanceof Invoice) {
            throw new AuthorizationException;
        }

        Gate::forUser($actor)->authorize($record->exists ? 'update' : 'create', $record->exists ? $record : Invoice::class);
        $selectedTenantId = old('tenant_id', request()->query('tenant_id'));
        $selectedTenant = is_string($selectedTenantId) || is_int($selectedTenantId)
            ? Tenant::with('subscription.plan')
                ->whereKey($selectedTenantId)
                ->first()
            : null;
        $currency = $record->currency
            ?? $selectedTenant?->subscription?->currency
            ?? ($this->billing()['currency'] ?? 'BDT');

        return [
            'invoice' => $record,
            'selectedTenant' => $selectedTenant,
            'currency' => $currency,
            'defaultCurrency' => $this->billing()['currency'] ?? 'BDT',
            'selectedTenantId' => $selectedTenantId,
            'items' => $record->items->isNotEmpty()
                ? $record->items
                : $this->initialPlanItems($record),
        ];
    }

    public function showData(Account $actor, Invoice $invoice): array
    {
        Gate::forUser($actor)->authorize('view', $invoice);
        $invoice->load(['items', 'tenant:id,name,owner_email,address']);
        $payments = $invoice->payments()
            ->limit(20)
            ->get();
        $canRecordPayment = $invoice->isPayable()
            && Gate::forUser($actor)->allows('create', Payment::class);
            // dd($invoice->tenant);

        return [
            'invoice' => $invoice,
            'pageTitle' => $invoice->number ?? 'Invoice #'.$invoice->getKey(),
            'statusLabel' => $invoice->displayStatus(),
            'merchant' => $invoice->merchant_snapshot ?? $this->merchant(),
            'customer' => $invoice->customer_snapshot ?? [
                'name' => $invoice->tenant->name,
                'email' => $invoice->tenant->owner_email,
                'address' => $invoice->tenant->address,
            ],
            'items' => $invoice->items,
            'subtotal' => Money::decimal($invoice->subtotal_minor),
            'total' => Money::decimal($invoice->total_minor),
            'paid' => Money::decimal($invoice->paid_minor),
            'balance' => Money::decimal($invoice->outstandingMinor()),
            'issuedDate' => $invoice->issued_at?->format('d M Y'),
            'dueDate' => $invoice->due_at?->format('d M Y'),
            'periodLabel' => $invoice->period_start && $invoice->period_end
                ? $invoice->period_start->format('d M Y').' – '.$invoice->period_end->format('d M Y')
                : null,
            'publicInvoiceUrl' => $invoice->issued_at !== null && filled($invoice->public_token)
                ? route('core.public-invoices.show', $invoice->public_token)
                : null,
            'payments' => $payments,
            'canRecordPayment' => $canRecordPayment,
            'paymentIdempotencyKey' => $canRecordPayment ? (string) Str::uuid() : null,
            'checkout' => app(CheckoutService::class)->options($actor, $invoice),
        ];
    }

    public function indexData(Account $actor, array $filters): array
    {
        Gate::forUser($actor)->authorize('viewAny', Invoice::class);

        return $this->overviewData($actor, $filters);
    }

    public function billingData(Account $actor, array $filters): array
    {
        $tenant = Tenant::current();

        if ($actor instanceof Admin || $tenant === null || ! app(BillingPolicy::class)->view($actor)) {
            throw new AuthorizationException;
        }

        $subscription = Subscription::forTenant($tenant);

        return $this->overviewData($actor, $filters, $tenant, $subscription) + ['subscription' => $subscription];
    }

    private function overviewData(Account $actor, array $filters, ?Tenant $tenant = null, ?Subscription $subscription = null): array
    {
        $isPlatform = $tenant === null;
        $model = new Invoice;
        $query = $model->listQuery();

        if ($tenant !== null) {
            $query->where('tenant_id', $tenant->getKey())
                ->whereNotNull('issued_at')
                ->where('status', '!=', Invoice::STATUS_VOID);
        } else {
            $query->where('status', '!=', Invoice::STATUS_VOID);
        }

        $selectedWorkspace = null;
        $summaryQuery = clone $query;

        if ($isPlatform && isset($filters['filter_tenant_id'])) {
            $summaryQuery->where($model->qualifyColumn('tenant_id'), $filters['filter_tenant_id']);
            $selectedWorkspace = Tenant::query()->find($filters['filter_tenant_id'], ['id', 'name']);
        }

        $summaries = (clone $summaryQuery)
            ->withoutEagerLoads()
            ->reorder()
            ->select('currency')
            ->selectRaw('COUNT(*) as invoice_count, SUM(total_minor) as total, SUM(paid_minor) as paid, SUM(GREATEST(total_minor - paid_minor, 0)) as balance')
            ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_PAID])
            ->groupBy('currency')
            ->orderBy('currency')
            ->toBase()
            ->get();

        $canReviewPayments = $isPlatform && Gate::forUser($actor)->allows('create', Payment::class);
        $manualSubmissions = collect();

        if (! $isPlatform || $canReviewPayments) {
            $submissions = CheckoutAttempt::where('provider', 'manual')
                ->with('invoice:id,number,tenant_id,issued_at')
                ->orderByDesc('id')
                ->limit(20);

            if ($isPlatform) {
                $submissions->where('status', CheckoutAttempt::STATUS_REVIEW);
            } else {
                $submissions->whereHas('invoice', fn (Builder $invoices) => $invoices
                    ->where('tenant_id', $tenant->getKey())
                    ->whereNotNull('issued_at'));
            }

            $manualSubmissions = $submissions->get([
                'id', 'invoice_id', 'status', 'manual_method_name', 'submitted_reference',
                'amount_minor', 'extra_charge_minor', 'currency', 'created_at', 'notes', 'proof_path',
            ]);
        }

        $status = $filters['status'] ?? null;
        $recordFilters = $filters;
        $recordQuery = clone $query;

        if ($status === 'overdue') {
            $recordQuery->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIALLY_PAID])
                ->whereColumn($model->qualifyColumn('paid_minor'), '<', $model->qualifyColumn('total_minor'))
                ->whereNotNull($model->qualifyColumn('due_at'))
                ->whereDate($model->qualifyColumn('due_at'), '<', today());
            unset($recordFilters['status']);
        }

        $records = $model->paginateRecords($recordFilters, $recordQuery);
        if ($status === 'overdue') {
            $records->appends(['status' => $status]);
        }

        return [
            'pageTitle' => $isPlatform ? 'Invoice' : 'Billing',
            'isPlatform' => $isPlatform,
            'records' => $records,
            'filterOptions' => $model->queryContract()['filterable'],
            'selectedWorkspace' => $selectedWorkspace,
            'invoiceRoutePrefix' => $isPlatform ? 'core.invoices' : 'tenantcore.billing',
            'summaries' => $summaries,
            'currentSubscription' => $subscription === null ? null : [
                'planName' => $subscription->plan->name,
                'status' => Subscription::STATUSES[$subscription->status],
                'price' => $subscription->price,
                'currency' => $subscription->currency,
                'interval' => $subscription->billing_interval === 'yearly' ? 'Yearly' : 'Monthly',
                'periodStart' => $subscription->current_period_starts_at?->format('d M Y'),
                'periodEnd' => $subscription->current_period_ends_at?->format('d M Y'),
                'trialEnd' => $subscription->trial_ends_at?->format('d M Y'),
                'cancelAtPeriodEnd' => $subscription->cancel_at_period_end,
                'userLimit' => $subscription->plan->user_limit,
                'features' => array_keys(array_filter($subscription->plan->features ?? [])),
            ],
            'canReviewPayments' => $canReviewPayments,
            'paymentIdempotencyKey' => $canReviewPayments ? (string) Str::uuid() : null,
            'manualSubmissions' => $manualSubmissions,
        ];
    }

    private function issueLocked(Invoice $invoice): Invoice
    {
        $billing = $this->billing();
        $year = (int) now()->format('Y');

        InvoiceSequence::firstOrCreate(['year' => $year], ['counter' => 0]);
        $sequence = InvoiceSequence::where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();
        $sequence->counter++;
        $sequence->save();

        $prefix = $billing['invoice_prefix'] ?? 'INV';

        $tenant = Tenant::findOrFail($invoice->tenant_id);
        $invoice->number = $prefix.'-'.$year.'-'.str_pad((string) $sequence->counter, 6, '0', STR_PAD_LEFT);
        $invoice->merchant_snapshot = $this->merchant();
        $invoice->customer_snapshot = ['name' => $tenant->name, 'email' => $tenant->owner_email];
        $invoice->payment_instructions = $billing['payment_instructions'] ?? '';
        $invoice->public_token ??= bin2hex(random_bytes(32));
        $invoice->status = match (true) {
            $invoice->paid_minor >= $invoice->total_minor => Invoice::STATUS_PAID,
            $invoice->paid_minor > 0 => Invoice::STATUS_PARTIALLY_PAID,
            default => Invoice::STATUS_ISSUED,
        };
        $invoice->issued_at = now();
        $invoice->save();

        return $invoice;
    }

    private function billing(): array
    {
        return Setting::values('billing', 'central');
    }

    private function merchant(): array
    {
        $values = Setting::values('company', 'central');

        return [
            'name' => $values['name'] ?? config('app.name'),
            'email' => $values['email'] ?? config('mail.from.address'),
            'phone' => $values['phone'] ?? '',
            'address' => $values['address'] ?? '',
            'tax_id' => $values['tax_id'] ?? '',
        ];
    }

    private function initialPlanItems(Invoice $invoice): array
    {
        if ($invoice->exists) {
            return [];
        }

        $tenantId = request()->query('tenant_id');
        if (! is_string($tenantId) && ! is_int($tenantId)) {
            return [];
        }

        $tenant = Tenant::with('subscription.plan')
            ->whereKey($tenantId)
            ->first();
        $subscription = $tenant?->subscription;

        if ($subscription === null) {
            return [];
        }

        return [[
            'description' => ($subscription->plan?->name ?? 'Subscription').' — '.$subscription->billing_interval.' subscription',
            'quantity' => 1,
            'unit_amount_minor' => $subscription->price_minor,
            'position' => 0,
            'is_plan' => true,
        ]];
    }
}
