<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\CheckoutAttempt;
use Modules\Core\Services\CheckoutService;

class GatewayController extends Controller
{
    public function callback(Request $request, string $gateway, string $token, CheckoutService $payments): RedirectResponse
    {
        $callbackValues = $this->callbackValues($request);

        try {
            $attempt = $payments->verify($gateway, $token, $callbackValues);
        } catch (ValidationException) {
            $attempt = CheckoutAttempt::where('token', $token)
                ->where('provider', $gateway)
                ->firstOrFail();

            if (! in_array($attempt->status, [CheckoutAttempt::STATUS_PAID, CheckoutAttempt::STATUS_FAILED], true)) {
                return redirect()->to($attempt->return_url)
                    ->with('info', 'Gateway returned to the site, but payment confirmation is still pending. The invoice will update after verification.');
            }
        }

        $response = redirect()->to($attempt->return_url);

        if ($attempt->status === CheckoutAttempt::STATUS_PAID) {
            return $response->with('status', 'Payment confirmed and recorded. Thank you.');
        }

        return $response;
    }

    public function notify(Request $request, string $gateway, string $token, CheckoutService $payments): JsonResponse
    {
        $attempt = $payments->verify($gateway, $token, $this->callbackValues($request));

        return response()->json([
            'received' => true,
            'status' => $attempt->status,
        ]);
    }

    private function callbackValues(Request $request): array
    {
        return $request->validate([
            'val_id' => ['nullable', 'string', 'max:190'],
            'paymentID' => ['nullable', 'string', 'max:190'],
            'paymentId' => ['nullable', 'string', 'max:190'],
            'payment_ref_id' => ['nullable', 'string', 'max:190'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
