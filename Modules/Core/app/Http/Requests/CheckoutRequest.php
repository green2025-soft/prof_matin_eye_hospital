<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Setting;
use Modules\Core\Policies\BillingPolicy;

class CheckoutRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice && app(BillingPolicy::class)->pay($this->user('web'), $invoice);
    }

    public function rules(): array
    {
        $provider = $this->input('provider');
        $manualMethods = Setting::values('manual', 'central')['methods'] ?? [];
        $manualMethodIds = array_values(array_filter(array_map(
            fn (array $method): mixed => $method['id'] ?? null,
            is_array($manualMethods) ? $manualMethods : [],
        ), 'is_string'));

        return [
            'provider' => ['required', Rule::in(['manual', ...array_keys(config('billing.drivers'))])],
            'amount' => ['required', 'string', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'manual_method_id' => [
                Rule::prohibitedIf($provider !== 'manual'),
                Rule::requiredIf($provider === 'manual' && $manualMethodIds !== []),
                'nullable',
                'string',
                Rule::in($manualMethodIds),
            ],
            'submitted_reference' => ['nullable', 'string', 'max:190'],
            'proof' => [
                Rule::prohibitedIf($provider !== 'manual'),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'extensions:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function payload(): array
    {
        $invoice = $this->route('invoice');

        return parent::payload() + [
            'invoice_id' => $invoice->getKey(),
            'return_url' => route('tenantcore.billing.show', $invoice->getKey()),
        ];
    }
}
