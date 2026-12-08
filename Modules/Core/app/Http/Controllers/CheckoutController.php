<?php

namespace Modules\Core\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Http\Requests\CheckoutRequest;
use Modules\Core\Http\Requests\PaymentReviewRequest;
use Modules\Core\Models\Account;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Models\Invoice;
use Modules\Core\Models\Payment;
use Modules\Core\Policies\BillingPolicy;
use Modules\Core\Services\CheckoutService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CheckoutController extends BaseController
{
    protected string $model = CheckoutAttempt::class;

    protected string $title = 'Payment request';

    protected string $service = CheckoutService::class;

    protected string $parameter = 'checkout';

    // Bind the invoice before CheckoutRequest authorizes and prepares its payload.
    public function store(CheckoutRequest $request, Invoice $invoice): RedirectResponse
    {
        return $this->saveData($request);
    }

    public function reconcile(Request $request, Invoice $invoice, CheckoutAttempt $checkout, CheckoutService $payments): RedirectResponse
    {
        $actor = $request->user('web');
        abort_unless(
            $actor instanceof Account
                && app(BillingPolicy::class)->view($actor)
                && $invoice->issued_at !== null
                && $invoice->status !== Invoice::STATUS_VOID,
            403,
        );
        abort_unless(
            (int) $checkout->invoice_id === (int) $invoice->getKey()
                && (int) $checkout->active_invoice_id === (int) $invoice->getKey()
                && $checkout->status === CheckoutAttempt::STATUS_READY
                && $checkout->provider !== 'manual',
            404,
        );

        $attempt = $payments->reconcile($checkout);
        $message = match ($attempt->status) {
            CheckoutAttempt::STATUS_PAID => 'Payment confirmed. Thank you.',
            CheckoutAttempt::STATUS_FAILED => 'The provider confirmed that payment did not complete. You can try again now.',
            default => null,
        };

        $response = redirect()->route('tenantcore.billing.show', $invoice);

        if ($message === null) {
            return $response;
        }

        return $response->with($attempt->status === CheckoutAttempt::STATUS_PAID ? 'status' : 'warning', $message);
    }

    public function approve(PaymentReviewRequest $request, CheckoutAttempt $checkout, CheckoutService $payments): RedirectResponse
    {
        $payments->approve($request->user('web'), $checkout);

        return redirect()
            ->route('core.invoices.index')
            ->with('status', 'Manual payment approved.');
    }

    public function reject(PaymentReviewRequest $request, CheckoutAttempt $checkout, CheckoutService $payments): RedirectResponse
    {
        $payments->reject($request->user('web'), $checkout, $request->validated('reason'));

        return redirect()
            ->route('core.invoices.index')
            ->with('status', 'Manual payment rejected.');
    }

    public function proof(CheckoutAttempt $checkout): StreamedResponse
    {
        Gate::authorize('create', Payment::class);

        $path = $checkout->proof_path;
        abort_unless(
            $checkout->provider === 'manual'
                && is_string($path)
                && str_starts_with($path, 'checkout-proofs/')
                && Storage::disk('local')->exists($path),
            404,
        );

        return Storage::disk('local')->download($path, null, [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function redirectAfterWrite(?Model $record = null): RedirectResponse
    {
        return filled($record->redirect_url) ? redirect()
            ->away($record->redirect_url) : redirect()
            ->to($record->return_url);
    }
}
