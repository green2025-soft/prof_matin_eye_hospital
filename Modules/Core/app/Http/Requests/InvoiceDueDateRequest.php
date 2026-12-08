<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Modules\Core\Models\Invoice;

class InvoiceDueDateRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $invoice = $this->record();

        return $invoice instanceof Invoice && Gate::allows('updateDueDate', $invoice);
    }

    public function rules(): array
    {
        return [
            'due_at' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
