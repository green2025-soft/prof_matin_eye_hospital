<?php

namespace Modules\Core\Http\Requests;

use Modules\Core\Models\Invoice;

class PublicCheckoutRequest extends CheckoutRequest
{
    private ?Invoice $publicInvoice = null;

    public function authorize(): bool
    {
        $invoice = $this->invoice();

        return $invoice->isPayable() && $invoice->outstandingMinor() > 0;
    }

    public function isUpdate(): bool
    {
        return false;
    }

    public function invoice(): Invoice
    {
        if ($this->publicInvoice === null) {
            $this->publicInvoice = Invoice::where('public_token', $this->publicToken())
                ->whereNotNull('issued_at')
                ->firstOrFail();
        }

        return $this->publicInvoice;
    }

    public function publicToken(): string
    {
        $token = $this->route('token');
        abort_unless(is_string($token), 404);

        return $token;
    }

    public function payload(): array
    {
        return $this->validated() + [
            'invoice_id' => $this->invoice()->getKey(),
            'return_url' => route('core.public-invoices.show', $this->publicToken()),
        ];
    }
}
