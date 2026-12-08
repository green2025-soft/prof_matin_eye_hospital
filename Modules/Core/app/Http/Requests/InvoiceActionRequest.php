<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Modules\Core\Models\Invoice;

class InvoiceActionRequest extends BaseRequest
{
    protected bool $partialUpdates = false;

    public function authorize(): bool
    {
        $invoice = $this->record();

        return $invoice instanceof Invoice && $this->routeIs('core.invoices.issue')
            && Gate::allows('issue', $invoice);
    }

    public function rules(): array
    {
        return ['reason' => ['prohibited']];
    }
}
