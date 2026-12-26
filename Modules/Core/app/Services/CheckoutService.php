<?php

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\PaymentGateway;
use Modules\Core\Helpers\Money;
use Modules\Core\Models\Account;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Payment;
use Modules\Core\Models\Setting;
use Modules\Core\Models\Tenant;
use Modules\Core\Policies\BillingPolicy;
use SensitiveParameter;

class CheckoutService
{
    public function __construct(private PaymentService $payments, private BillingPolicy $policy) {}

    public function options(Account $actor, Invoice $invoice): array
    {
        $canPay = $this->policy->pay($actor, $invoice);
        $checkoutAction = $canPay ? route('tenantcore.billing.checkouts.store', ['invoice' => $invoice->getKey()]) : '';

        return $this->optionsForInvoice($invoice, $canPay, $checkoutAction);
    }

    public function publicOptions(Invoice $invoice, string $token): array
    {
        $canPay = $invoice->isPayable() && $invoice->outstandingMinor() > 0;
        $checkoutAction = $canPay
            ? route('core.public-invoices.checkout', ['token' => $token])
            : '';

        return $this->optionsForInvoice($invoice, $canPay, $checkoutAction);
    }

    private function optionsForInvoice(Invoice $invoice, bool $canPay, string $checkoutAction): array
    {
        $available = $invoice->currency === 'BDT' ? Payment::PROVIDERS : ['manual'];
        $providers = [];
        $manualInstructions = '';
        $manualMethods = [];
        $preferredProvider = Setting::values('billing', 'central')['default_payment_method'] ?? 'manual';

        if ($canPay) {
            $settings = Setting::on('central')->whereIn('group', $available)->where('data->enabled', true)->orderBy('id')->get(['group', 'data']);

            foreach ($settings as $setting) {
                $values = $setting->publicValues();
                $charge = Money::percentageOf($invoice->outstandingMinor(), $values['extra_charge']);
                $providers[$setting->group] = [
                    'label' => filled($values['display_name'] ?? '')
                        ? trim($values['display_name'])
                        : config('settings.groups.'.$setting->group.'.label'),
                    'extraChargePercent' => $values['extra_charge'],
                    'extraCharge' => Money::decimal($charge),
                    'total' => Money::decimal($invoice->outstandingMinor() + $charge),
                ];

                if ($setting->group === 'manual') {
                    $manualInstructions = $values['instructions'];
                    $manualMethods = $values['methods'];
                }
            }
        }

        $activeAttempts = $canPay ? CheckoutAttempt::where('active_invoice_id', $invoice->getKey())
            ->orderByDesc('id')
            ->get(['id', 'provider', 'manual_method_name', 'manual_method_id', 'status', 'redirect_url', 'submitted_reference', 'amount_minor', 'extra_charge_minor', 'created_at']) : collect();
        $active = $activeAttempts->first();
        $reservedMinor = $this->reservedPrincipalMinor($activeAttempts);
        $availableMinor = max(0, $invoice->outstandingMinor() - $reservedMinor);

        foreach ($providers as $provider => $method) {
            $charge = Money::percentageOf($availableMinor, $method['extraChargePercent']);
            $providers[$provider]['extraCharge'] = Money::decimal($charge);
            $providers[$provider]['total'] = Money::decimal($availableMinor + $charge);
        }

        return [
            'canPay' => $canPay,
            'providers' => $providers,
            'defaultProvider' => isset($providers[$preferredProvider]) ? $preferredProvider : (isset($providers['manual']) ? 'manual' : array_key_first($providers)),
            'availableBalance' => Money::decimal($availableMinor),
            'manualInstructions' => $manualInstructions,
            'manualMethods' => $manualMethods,
            'activeAttempt' => $active === null ? null : [
                'id' => $active->getKey(),
                'provider' => $active->provider,
                'canCheck' => $active->status === CheckoutAttempt::STATUS_READY && $active->provider !== 'manual',
                'reference' => $active->submitted_reference,
                'url' => $active->status === CheckoutAttempt::STATUS_READY ? $active->redirect_url : null,
                'extraCharge' => Money::decimal($active->extra_charge_minor),
                'total' => Money::decimal($active->amount_minor),
                'message' => match ($active->status) {
                    CheckoutAttempt::STATUS_REVIEW => 'Your manual payment is awaiting platform approval.',
                    CheckoutAttempt::STATUS_READY => 'Gateway payment is awaiting confirmation. The invoice and workspace access are unchanged while we verify the result.',
                    default => 'Your payment request is being prepared. Please check again shortly.',
                },
            ],
            'checkoutAction' => $canPay ? $checkoutAction : null,
        ];
    }

    public function save(Account $actor, ?Model $record, array $values): CheckoutAttempt
    {
        if ($record !== null) {
            throw new AuthorizationException;
        }

        $invoice = Invoice::findOrFail($values['invoice_id']);
        abort_unless($this->policy->pay($actor, $invoice), 403);

        return $this->start($invoice, $values, $actor, null);
    }

    public function savePublic(Invoice $invoice, array $values, string $token): CheckoutAttempt
    {
        return $this->start($invoice, $values, null, $token);
    }

    private function start(Invoice $invoice, array $values, ?Account $actor, ?string $publicToken): CheckoutAttempt
    {
        $provider = $values['provider'];
        $settings = Setting::values($provider, 'central');
        if ($provider === 'bkash') {
            $settings['api_version'] = 'v2';
        }

        if (! $settings['enabled'] || ($provider !== 'manual' && $invoice->currency !== 'BDT')) {
            throw ValidationException::withMessages(['provider' => 'Select an enabled payment provider for this currency.']);
        }

        $this->assertEnvironment($settings);
        $manualMethod = $provider === 'manual' ? $this->manualMethod($settings, $values['manual_method_id'] ?? null) : null;
        $paymentAmount = Money::minor($values['amount']);

        $attempt = $invoice->locked(function (Invoice $current) use ($actor, $publicToken, $values, $provider, $settings, $manualMethod, $paymentAmount): CheckoutAttempt {
            abort_if($current->tenant()->lockForUpdate()->value('status') === Tenant::STATUS_DELETING, 409, 'This tenant is being deleted.');
            $canPay = $actor === null
                ? $current->public_token === $publicToken && $current->isPayable() && $current->outstandingMinor() > 0
                : $this->policy->pay($actor, $current);
            abort_unless($canPay, 403);

            if ($paymentAmount < 1 || $paymentAmount > $current->outstandingMinor()) {
                throw ValidationException::withMessages(['amount' => 'Enter a payment amount within the remaining invoice balance.']);
            }

            $activeAttempts = CheckoutAttempt::where('active_invoice_id', $current->getKey())
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();
            $active = $activeAttempts->first(function (CheckoutAttempt $attempt) use ($provider, $manualMethod): bool {
                if ($attempt->provider !== $provider) {
                    return false;
                }

                if ($provider !== 'manual') {
                    return true;
                }

                $methodId = $manualMethod['id'] ?? null;
                $methodName = $manualMethod['name'] ?? null;

                return $attempt->manual_method_id === $methodId
                    || ($attempt->manual_method_id === null && $attempt->manual_method_name === $methodName);
            });

            if ($active !== null) {
                if ($active->status === CheckoutAttempt::STATUS_CREATING) {
                    throw ValidationException::withMessages(['provider' => 'A payment request already exists for this invoice. Resume it or wait for its result.']);
                }

                $reservedAmount = $active->amount_minor - $active->extra_charge_minor;

                if ($reservedAmount !== $paymentAmount) {
                    throw ValidationException::withMessages(['provider' => 'A payment request already exists for this method and amount. Check its status before trying again.']);
                }

                return $active;
            }

            $reservedMinor = $this->reservedPrincipalMinor($activeAttempts);

            if ($paymentAmount > $current->outstandingMinor() - $reservedMinor) {
                throw ValidationException::withMessages(['amount' => 'The amount exceeds the invoice balance available after pending payments.']);
            }

            $attempt = new CheckoutAttempt;
            $extraCharge = Money::percentageOf($paymentAmount, $settings['extra_charge']);
            $amount = $paymentAmount + $extraCharge;

            if ($amount > Invoice::MAX_MINOR) {
                throw ValidationException::withMessages(['provider' => 'The total including extra charge exceeds the payment limit.']);
            }

            $proofPath = null;
            if (isset($values['proof'])) {
                $disk = Storage::disk('local');
                $proofPath = $values['proof']->store('checkout-proofs', 'local');

                if (! is_string($proofPath)) {
                    throw ValidationException::withMessages(['proof' => 'The payment slip could not be stored. Please try again.']);
                }

                $current->getConnection()->afterRollBack(fn () => $disk->delete($proofPath));
            }

            $attempt->forceFill([
                'invoice_id' => $current->getKey(),
                'active_invoice_id' => $current->getKey(),
                'token' => (string) Str::uuid(),
                'reference' => Str::upper(Str::random(20)),
                'provider' => $provider,
                'manual_method_name' => $manualMethod['name'] ?? null,
                'manual_method_id' => $manualMethod['id'] ?? null,
                'amount_minor' => $amount,
                'extra_charge_minor' => $extraCharge,
                'currency' => $current->currency,
                'status' => $provider === 'manual' ? CheckoutAttempt::STATUS_REVIEW : CheckoutAttempt::STATUS_CREATING,
                'submitted_reference' => $provider === 'manual' ? ($values['submitted_reference'] ?? null) : null,
                'notes' => $values['notes'] ?? null,
                'credential_snapshot' => $provider === 'manual' ? null : $settings,
                'proof_path' => $proofPath,
                'return_url' => $values['return_url'],
                'expires_at' => now()->addDay(),
            ]);
            $attempt->save();

            return $attempt;
        });

        if ($attempt->status !== CheckoutAttempt::STATUS_CREATING) {
            return $attempt;
        }

        try {
            $settings['notify_url'] = $this->callbackUrl($attempt, 'gateway.notify');
            $callbackUrl = $this->callbackUrl($attempt);
            $checkout = $this->gateway($provider)->start($attempt->load('invoice'), $settings, $callbackUrl);
        } catch (ValidationException $exception) {
            $current = $this->finishStart($attempt, [
                'status' => CheckoutAttempt::STATUS_FAILED,
                'active_invoice_id' => null,
                'credential_snapshot' => null,
            ]);

            if ($current->status !== CheckoutAttempt::STATUS_FAILED) {
                return $current;
            }

            throw $exception;
        }

        return $this->finishStart($attempt, [
            'provider_reference' => $checkout->reference,
            'redirect_url' => $checkout->url,
            'status' => CheckoutAttempt::STATUS_READY,
        ]);
    }

    public function verify(string $provider, #[SensitiveParameter] string $token, array $callback = []): CheckoutAttempt
    {
        $attempt = CheckoutAttempt::where('token', $token)
            ->where('provider', $provider)
            ->firstOrFail();

        if (in_array($attempt->status, [CheckoutAttempt::STATUS_PAID, CheckoutAttempt::STATUS_FAILED], true)) {
            return $attempt;
        }

        $settings = $attempt->credential_snapshot ?? [];
        $this->assertEnvironment($settings);
        $result = $this->gateway($provider)->verify($attempt, $settings, $callback);

        if ($result->status === 'pending') {
            return CheckoutAttempt::whereKey($attempt->getKey())->firstOrFail();
        }

        return $attempt->invoice->locked(function (Invoice $invoice) use ($attempt, $result): CheckoutAttempt {
            $current = CheckoutAttempt::whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($current->status, [CheckoutAttempt::STATUS_PAID, CheckoutAttempt::STATUS_FAILED], true)) {
                return $current;
            }

            if ($result->status === 'paid') {
                if ($result->amountMinor !== $current->amount_minor || $result->currency !== $current->currency
                    || $result->merchantReference !== $current->reference || ! filled($result->reference)) {
                    throw ValidationException::withMessages(['gateway' => 'Payment verification did not match the invoice.']);
                }

                $payment = $this->payments->record($invoice, [
                    'provider' => $current->provider,
                    'idempotency_key' => 'checkout:'.$current->token,
                    'provider_reference' => $result->reference,
                    'amount_minor' => $current->amount_minor - $current->extra_charge_minor,
                    'extra_charge_minor' => $current->extra_charge_minor,
                    'method' => $current->manual_method_name
                        ?: $this->methodName($current->provider, $current->credential_snapshot ?? []),
                    'checkout_id' => $current->getKey(),
                ]);
                $current->payment_id = $payment->getKey();
                $current->status = CheckoutAttempt::STATUS_PAID;
            } elseif ($result->status === 'failed') {
                $current->status = CheckoutAttempt::STATUS_FAILED;
            } else {
                throw ValidationException::withMessages(['gateway' => 'The payment provider returned an unknown result.']);
            }

            $current->active_invoice_id = null;
            $current->credential_snapshot = null;
            $current->save();

            return $current;
        });
    }

    public function approve(Account $actor, CheckoutAttempt $attempt): CheckoutAttempt
    {
        return $actor->withAccessLock(function (Account $freshActor) use ($attempt): CheckoutAttempt {
            Gate::forUser($freshActor)->authorize('create', Payment::class);

            return $attempt->invoice->locked(function (Invoice $invoice) use ($freshActor, $attempt): CheckoutAttempt {
                $current = CheckoutAttempt::whereKey($attempt->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($current->status === CheckoutAttempt::STATUS_PAID) {
                    return $current;
                }

                $this->assertReviewable($current);
                $payment = $this->payments->record($invoice, [
                    'provider' => 'manual',
                    'idempotency_key' => 'checkout:'.$current->token,
                    'provider_reference' => $current->submitted_reference,
                    'amount_minor' => $current->amount_minor - $current->extra_charge_minor,
                    'extra_charge_minor' => $current->extra_charge_minor,
                    'method' => $current->manual_method_name
                        ?: $this->methodName($current->provider, $current->credential_snapshot ?? []),
                    'notes' => $current->notes,
                    'checkout_id' => $current->getKey(),
                ], $freshActor);
                $current->forceFill(['payment_id' => $payment->getKey(), 'status' => CheckoutAttempt::STATUS_PAID, 'active_invoice_id' => null])->save();

                return $current;
            });
        });
    }

    public function reconcile(CheckoutAttempt $attempt): CheckoutAttempt
    {
        $current = CheckoutAttempt::whereKey($attempt->getKey())->firstOrFail();

        if ($current->status === CheckoutAttempt::STATUS_CREATING) {
            $current = $current->invoice->locked(function () use ($current): CheckoutAttempt {
                $pending = CheckoutAttempt::whereKey($current->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                // No checkout URL reached the customer before this interrupted initialization.
                if ($pending->status === CheckoutAttempt::STATUS_CREATING
                    && $pending->provider_reference === null && $pending->redirect_url === null
                    && $pending->payment_id === null && $pending->expires_at?->isPast()
                    && $pending->created_at->lte(now()->subDay())) {
                    $pending->forceFill([
                        'status' => CheckoutAttempt::STATUS_FAILED,
                        'active_invoice_id' => null,
                        'credential_snapshot' => null,
                    ])->save();
                }

                return $pending;
            });
        }

        return $current->status === CheckoutAttempt::STATUS_READY
            ? $this->verify($current->provider, $current->token) : $current;
    }

    public function reject(Account $actor, CheckoutAttempt $attempt, ?string $reason): CheckoutAttempt
    {
        return $actor->withAccessLock(function (Account $freshActor) use ($attempt, $reason): CheckoutAttempt {
            Gate::forUser($freshActor)->authorize('create', Payment::class);

            return $attempt->invoice->locked(function () use ($attempt, $reason): CheckoutAttempt {
                $current = CheckoutAttempt::whereKey($attempt->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->assertReviewable($current);
                $current->forceFill(['status' => CheckoutAttempt::STATUS_FAILED, 'active_invoice_id' => null,
                    'notes' => filled($reason) ? $reason : $current->notes])->save();

                return $current;
            });
        });
    }

    private function assertReviewable(CheckoutAttempt $attempt): void
    {
        if ($attempt->provider !== 'manual' || $attempt->status !== CheckoutAttempt::STATUS_REVIEW) {
            throw ValidationException::withMessages(['payment' => 'Only a pending manual payment can be reviewed.']);
        }
    }

    private function finishStart(CheckoutAttempt $attempt, #[SensitiveParameter] array $values): CheckoutAttempt
    {
        return $attempt->invoice->locked(function () use ($attempt, $values): CheckoutAttempt {
            $current = CheckoutAttempt::whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($current->status === CheckoutAttempt::STATUS_CREATING) {
                $current->forceFill($values)->save();
            }

            return $current;
        });
    }

    private function gateway(string $provider): PaymentGateway
    {
        $driver = config('billing.drivers.'.$provider);
        abort_unless(is_string($driver) && is_subclass_of($driver, PaymentGateway::class), 404);

        return app($driver);
    }

    private function callbackUrl(CheckoutAttempt $attempt, string $name = 'gateway.callback'): string
    {
        $path = route($name, ['gateway' => $attempt->provider, 'token' => $attempt->token], false);
        $base = config('billing.callback_base_url');

        if (! filled($base)) {
            $request = request();
            $port = in_array($request->getPort(), [80, 443], true) ? '' : ':'.$request->getPort();
            $base = $request->getScheme().'://'.config('multitenancy.central_domains.0').$port;
        }

        $parts = parse_url($base);
        $host = strtolower(is_array($parts) ? ($parts['host'] ?? '') : '');
        $isLocalHost = $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test');
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isPublicIp = $isIp && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || $host === '' || $isLocalHost || ($isIp && ! $isPublicIp)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw ValidationException::withMessages(['provider' => 'Set PAYMENT_CALLBACK_BASE_URL to the public HTTPS address of the central application before enabling online payments.']);
        }

        return rtrim($base, '/').$path;
    }

    private function methodName(string $provider, array $settings): string
    {
        $displayName = trim((string) ($settings['display_name'] ?? ''));

        return $displayName !== '' ? $displayName : config('settings.groups.'.$provider.'.label');
    }

    private function reservedPrincipalMinor(Collection $attempts): int
    {
        return $attempts->sum(
            fn (CheckoutAttempt $attempt): int => $attempt->amount_minor - $attempt->extra_charge_minor
        );
    }

    private function manualMethod(array $settings, mixed $methodId): ?array
    {
        $methods = $settings['methods'] ?? [];

        if ($methods === [] && blank($methodId)) {
            return null;
        }

        foreach ($methods as $method) {
            if (($method['id'] ?? null) === $methodId) {
                return $method;
            }
        }

        throw ValidationException::withMessages(['manual_method_id' => 'Select an available manual payment method.']);
    }

    private function assertEnvironment(#[SensitiveParameter] array $settings): void
    {
        if (app()->isProduction() && ($settings['sandbox'] ?? false)) {
            throw ValidationException::withMessages(['provider' => 'Configure live gateway credentials before accepting production payments.']);
        }
    }
}
