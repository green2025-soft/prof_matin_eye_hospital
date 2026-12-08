<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Core\Helpers\Money;
use Modules\Core\Http\Requests\PublicCheckoutRequest;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Models\Invoice;
use Modules\Core\Services\CheckoutService;

class PublicInvoiceController
{
    public function show(string $token, CheckoutService $checkouts): View
    {
        $invoice = Invoice::with(['items', 'tenant:id,name,address'])
            ->where('public_token', $token)
            ->whereNotNull('issued_at')
            ->firstOrFail();

        return view('core::invoices.public', [
            'invoice' => $invoice,
            'token' => $token,
            'pageTitle' => $invoice->number ?? 'Invoice #'.$invoice->getKey(),
            'statusLabel' => $invoice->displayStatus(),
            'merchant' => $invoice->merchant_snapshot ?? [],
            'customer' => $invoice->customer_snapshot ?? ['name' => $invoice->tenant->name],
            'subtotal' => Money::decimal($invoice->subtotal_minor),
            'total' => Money::decimal($invoice->total_minor),
            'paid' => Money::decimal($invoice->paid_minor),
            'balance' => Money::decimal($invoice->outstandingMinor()),
            'issuedDate' => $invoice->issued_at?->format('d M Y'),
            'dueDate' => $invoice->due_at?->format('d M Y'),
            'periodLabel' => $invoice->period_start && $invoice->period_end
                ? $invoice->period_start->format('d M Y').' – '.$invoice->period_end->format('d M Y')
                : null,
            'checkout' => $checkouts->publicOptions($invoice, $token),
        ]);
    }

    public function checkout(PublicCheckoutRequest $request, CheckoutService $checkouts): RedirectResponse
    {
        $attempt = $checkouts->savePublic($request->invoice(), $request->payload(), $request->publicToken());

        if (filled($attempt->redirect_url)) {
            return redirect()->away($attempt->redirect_url);
        }

        return redirect()
            ->route('core.public-invoices.show', $request->publicToken())
            ->with('status', 'Your manual payment submission is awaiting platform review.');
    }

    public function reconcile(string $token, CheckoutAttempt $checkout, CheckoutService $checkouts): RedirectResponse
    {
        $invoice = Invoice::where('public_token', $token)
            ->whereNotNull('issued_at')
            ->firstOrFail();
        abort_unless(
            $invoice->issued_at !== null
                && $invoice->status !== Invoice::STATUS_VOID
                && (int) $checkout->invoice_id === (int) $invoice->getKey()
                && (int) $checkout->active_invoice_id === (int) $invoice->getKey()
                && $checkout->status === CheckoutAttempt::STATUS_READY
                && $checkout->provider !== 'manual',
            404,
        );

        $attempt = $checkouts->reconcile($checkout);
        $message = match ($attempt->status) {
            CheckoutAttempt::STATUS_PAID => 'Payment confirmed. Thank you.',
            CheckoutAttempt::STATUS_FAILED => 'The provider confirmed that payment did not complete. You can try again now.',
            default => null,
        };

        $response = redirect()->route('core.public-invoices.show', $token);

        if ($message === null) {
            return $response;
        }

        return $response->with($attempt->status === CheckoutAttempt::STATUS_PAID ? 'status' : 'warning', $message);
    }
}
