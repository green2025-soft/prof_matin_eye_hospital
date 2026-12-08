<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Services\CheckoutService;

class GatewayController extends Controller
{
    public function callback(Request $request, string $gateway, string $token, CheckoutService $payments): RedirectResponse
    {
        $attempt = $payments->verify($gateway, $token, $this->callbackValues($request));
        [$flashKey, $message] = match ($attempt->status) {
            CheckoutAttempt::STATUS_PAID => [
                'status',
                'Payment confirmed and recorded. Thank you.',
            ],
            CheckoutAttempt::STATUS_FAILED => [
                'warning',
                'The provider confirmed that payment did not complete. The invoice is unchanged; you can try again.',
            ],
            default => [
                'warning',
                'Payment is still awaiting provider confirmation. The invoice and workspace access are unchanged while we verify the result.',
            ],
        };

        return redirect()
            ->to($attempt->return_url)
            ->with($flashKey, $message);
    }

    public function notify(Request $request, string $gateway, string $token, CheckoutService $payments): JsonResponse
    {
        $attempt = $payments->verify($gateway, $token, $this->callbackValues($request));

        return response()
            ->json([
                'received' => true,
                'status' => $attempt->status,
            ]);
    }

    private function callbackValues(Request $request): array
    {
        return $request->validate([
            'val_id' => ['nullable', 'string', 'max:190'],
            'paymentID' => ['nullable', 'string', 'max:190'],
            'payment_ref_id' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
