<?php

namespace Modules\Core\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Core\Helpers\Money;
use Modules\Core\Models\Account;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Payment;
use Modules\Core\Models\Setting;
use Modules\Core\Models\Subscription;

class PaymentService
{
    public function save(Account $actor, ?Model $record, array $values): Payment
    {
        return $actor->withAccessLock(function (Account $actor) use ($values): Payment {
            Gate::forUser($actor)->authorize('create', Payment::class);

            return $this->record(Invoice::findOrFail($values['invoice_id']), [
                'idempotency_key' => $values['idempotency_key'],
                'amount_minor' => Money::minor($values['amount']),
                'method' => $this->manualMethodName(),
            ], $actor);
        });
    }

    /** Receives validated manual input or a verified checkout settlement. */
    public function record(Invoice $invoice, array $values, ?Account $actor = null): Payment
    {
        $values += [
            'provider' => 'manual',
            'provider_reference' => null,
            'extra_charge_minor' => 0,
            'method' => $this->manualMethodName(),
        ];

        return $invoice->locked(function (Invoice $invoice, ?Subscription $subscription) use ($values, $actor): Payment {
            $existing = Payment::where('provider', $values['provider'])->where(function ($query) use ($values): void {
                $query->where('idempotency_key', $values['idempotency_key']);

                if ($values['provider_reference'] !== null) {
                    $query->orWhere('provider_reference', $values['provider_reference']);
                }
            })->first();

            if ($existing !== null) {
                if ($existing->invoice_id !== $invoice->getKey() || $existing->amount_minor !== $values['amount_minor']
                    || $existing->extra_charge_minor !== $values['extra_charge_minor'] || $existing->currency !== $invoice->currency
                    || $existing->provider_reference !== $values['provider_reference']) {
                    throw ValidationException::withMessages(['amount' => 'This payment was already recorded with different details.']);
                }

                return $existing;
            }

            $checkoutId = $values['checkout_id'] ?? null;
            $checkout = $checkoutId === null
                ? null
                : CheckoutAttempt::whereKey($checkoutId)
                    ->where('invoice_id', $invoice->getKey())
                    ->where('active_invoice_id', $invoice->getKey())
                    ->lockForUpdate()
                    ->first();
            $isGatewaySettlement = $values['provider'] !== 'manual' && $checkout !== null;

            if ($checkoutId !== null && ($checkout === null || $checkout->provider !== $values['provider'])) {
                throw ValidationException::withMessages(['invoice_id' => 'This checkout is no longer available for payment recording.']);
            }

            if ($values['provider'] !== 'manual' && ! $isGatewaySettlement) {
                throw ValidationException::withMessages(['invoice_id' => 'A verified gateway checkout is required to record this payment.']);
            }

            if ($checkoutId === null && CheckoutAttempt::where('active_invoice_id', $invoice->getKey())->exists()) {
                throw ValidationException::withMessages(['invoice_id' => 'Complete or review the pending checkout first.']);
            }

            if ($isGatewaySettlement && (
                $checkout->status !== CheckoutAttempt::STATUS_READY
                || $checkout->currency !== $invoice->currency
                || $checkout->amount_minor !== $values['amount_minor'] + $values['extra_charge_minor']
                || $invoice->issued_at === null
                || $invoice->status === Invoice::STATUS_VOID
            )) {
                throw ValidationException::withMessages(['invoice_id' => 'The verified checkout does not match an issued invoice.']);
            }

            if ($values['amount_minor'] < 1 || (! $isGatewaySettlement
                && (! $invoice->isPayable() || $values['amount_minor'] > $invoice->outstandingMinor()))) {
                throw ValidationException::withMessages(['amount' => 'Select an unpaid invoice and enter an amount within its remaining balance.']);
            }

            $wasFullyPaid = $invoice->paid_minor >= $invoice->total_minor;
            $payment = (new Payment)->forceFill([
                'invoice_id' => $invoice->getKey(),
                'tenant_id' => $invoice->tenant_id,
                'provider' => $values['provider'],
                'idempotency_key' => $values['idempotency_key'],
                'provider_reference' => $values['provider_reference'],
                'amount_minor' => $values['amount_minor'],
                'extra_charge_minor' => $values['extra_charge_minor'],
                'currency' => $invoice->currency,
                'method' => $values['method'],
                'notes' => $values['notes'] ?? null,
                'recorded_by' => $actor?->getKey(),
                'paid_at' => now(),
            ]);
            $payment->save();

            $invoice->paid_minor += $payment->amount_minor;
            $invoice->status = $invoice->paid_minor >= $invoice->total_minor ? Invoice::STATUS_PAID : Invoice::STATUS_PARTIALLY_PAID;
            $invoice->save();

            if ($subscription !== null && ! $wasFullyPaid && $invoice->status === Invoice::STATUS_PAID) {
                app(SubscriptionService::class)->activateFromInvoice($subscription, $invoice);
            }

            return $payment;
        });
    }

    private function manualMethodName(): string
    {
        $displayName = trim((string) (Setting::values('manual', 'central')['display_name'] ?? ''));

        return $displayName !== '' ? $displayName : config('settings.groups.manual.label');
    }
}
