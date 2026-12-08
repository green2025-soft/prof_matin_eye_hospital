<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Validation\Rule;

class SubscriptionRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'tenant_id' => $this->onCreate(['bail', 'required', 'integer', 'min:1', $this->existsIn('tenants'), $this->unique('tenant_id')]),
            'plan_id' => ['bail', 'required', 'integer', 'min:1', $this->existsIn('plans')],
            'starts_at' => $this->onCreate(
                ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            ),
            'invoice_generation_days_before' => [
                'present',
                'nullable',
                'integer',
                'between:0,'.\Modules\Core\Models\Subscription::MAX_INVOICE_GENERATION_DAYS,
            ],
            'renewal' => $this->onCreate(
                ['required', Rule::in(['renew'])],
                ['required', Rule::in(['renew', 'period_end', 'now'])],
            ),
        ];
    }
}
