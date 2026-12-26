<?php

namespace Modules\Core\Gateways;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Core\Helpers\Money;
use Modules\Core\Models\CheckoutAttempt;

final class BkashGateway extends BaseGateway
{
    public function start(CheckoutAttempt $attempt, #[\SensitiveParameter] array $settings, string $callbackUrl): GatewayCheckout
    {
        $this->assertCurrency($attempt);
        $legacy = $this->usesLegacyApi($settings);
        $payload = [
            'payerReference' => (string) $attempt->invoice->tenant_id,
            'callbackURL' => $callbackUrl,
            'amount' => Money::decimal($attempt->amount_minor),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $attempt->reference,
        ];

        if ($legacy) {
            $payload['mode'] = '0011';
        }

        $response = $this->request(
            $this->authorized($settings),
            'POST',
            $this->baseUrl($settings).($legacy ? '/create' : '/payment/create'),
            $payload,
        );
        $reference = $legacy ? ($response['paymentID'] ?? null) : ($response['paymentId'] ?? null);
        $url = $response['bkashURL'] ?? null;
        $validResponse = $legacy
            ? ($response['statusCode'] ?? null) === '0000'
            : ($response['transactionStatus'] ?? null) === 'Initiated';

        if (! $validResponse || ! is_string($reference) || $reference === '' || ! is_string($url) || $url === '') {
            throw ValidationException::withMessages(['gateway' => 'bKash could not initialize this payment. Check the merchant configuration.']);
        }

        return new GatewayCheckout($reference, $this->redirectUrl($url, ['bka.sh', 'bkash.com'], (bool) $settings['sandbox']));
    }

    public function verify(CheckoutAttempt $attempt, #[\SensitiveParameter] array $settings, array $callback): GatewayVerification
    {
        $this->assertCurrency($attempt);
        $legacy = $this->usesLegacyApi($settings);

        if (! is_string($attempt->provider_reference) || $attempt->provider_reference === '') {
            throw ValidationException::withMessages(['gateway' => 'This checkout has no bKash payment reference.']);
        }

        $http = $this->authorized($settings);
        $queryUrl = $this->baseUrl($settings).($legacy ? '/payment/status' : '/query/payment');
        $values = $legacy
            ? ['paymentID' => $attempt->provider_reference]
            : ['paymentId' => $attempt->provider_reference];
        $callbackPaymentId = $callback['paymentID'] ?? $callback['paymentId'] ?? null;
        $callbackStatus = strtolower((string) ($callback['status'] ?? ''));
        $callbackCancelled = $callbackPaymentId === $attempt->provider_reference
            && in_array($callbackStatus, ['cancel', 'cancelled', 'canceled', 'failed', 'failure'], true);

        if ($callbackStatus === 'success' && $callbackPaymentId === $attempt->provider_reference) {
            try {
                $response = $this->request($http, 'POST', $this->baseUrl($settings).($legacy ? '/execute' : '/payment/execute'), $values);
                $this->assertPaymentResponse($response);
            } catch (ValidationException) {
                // Query is bKash's recovery path when execute times out or already completed.
                $response = $this->request($http, 'POST', $queryUrl, $values);
                $this->assertPaymentResponse($response);
            }
        } else {
            $response = $this->request($http, 'POST', $queryUrl, $values);
            $this->assertPaymentResponse($response);
        }

        $responsePaymentId = $legacy ? ($response['paymentID'] ?? null) : ($response['paymentId'] ?? null);
        $status = $response['transactionStatus'] ?? null;

        if ($status !== 'Completed') {
            $failed = $responsePaymentId === $attempt->provider_reference
                && (in_array($status, ['Failed', 'Cancelled', 'Canceled', 'Expired'], true)
                    || ($callbackCancelled && in_array($status, ['Initiated', 'Pending'], true)));

            return new GatewayVerification($failed ? 'failed' : 'pending');
        }

        $reference = $legacy ? ($response['trxID'] ?? null) : ($response['trxId'] ?? null);
        $merchantReference = $legacy
            ? ($response['merchantInvoiceNumber'] ?? null)
            : ($response['merchantInvoice'] ?? $response['merchantInvoiceNumber'] ?? null);
        $amount = $response['amount'] ?? null;

        if (($legacy && ($response['statusCode'] ?? null) !== '0000')
            || $responsePaymentId !== $attempt->provider_reference
            || ($response['currency'] ?? null) !== 'BDT'
            || ! is_string($reference) || $reference === '' || ! is_scalar($amount)
            || ! is_string($merchantReference) || ! hash_equals($attempt->reference, $merchantReference)) {
            throw ValidationException::withMessages(['gateway' => 'bKash returned incomplete or mismatched payment verification.']);
        }

        try {
            $amountMinor = Money::minor((string) $amount);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['gateway' => 'bKash returned an invalid payment amount.']);
        }

        if ($amountMinor !== $attempt->amount_minor) {
            throw ValidationException::withMessages(['gateway' => 'The verified bKash amount does not match this checkout.']);
        }

        return new GatewayVerification('paid', $reference, $amountMinor, 'BDT', $merchantReference);
    }

    private function authorized(#[\SensitiveParameter] array $settings): PendingRequest
    {
        $key = 'gateway:bkash:'.hash('sha256', json_encode(Arr::only($settings, ['api_version', 'sandbox', 'app_key', 'app_secret', 'username', 'password']), JSON_THROW_ON_ERROR));
        $encryptedToken = Cache::get($key);
        $token = null;

        if (is_string($encryptedToken)) {
            try {
                $token = Crypt::decryptString($encryptedToken);
            } catch (DecryptException) {
                Cache::forget($key);
            }
        }

        if (! is_string($token) || $token === '') {
            $response = $this->request(
                $this->http()->withHeaders(['username' => $settings['username'], 'password' => $settings['password']]),
                'POST',
                $this->baseUrl($settings).($this->usesLegacyApi($settings) ? '/token/grant' : '/auth/grant-token'),
                [
                    'app_key' => $settings['app_key'],
                    'app_secret' => $settings['app_secret'],
                ],
            );
            $token = $response['id_token'] ?? null;

            if (($response['statusCode'] ?? null) !== '0000' || ! is_string($token) || $token === '') {
                throw ValidationException::withMessages(['gateway' => 'bKash merchant authentication failed. Check the configured credentials.']);
            }

            $expiresIn = filter_var($response['expires_in'] ?? 3600, FILTER_VALIDATE_INT);
            $ttl = max(1, min(3600, $expiresIn === false ? 3600 : $expiresIn) - 60);
            Cache::put($key, Crypt::encryptString($token), $ttl);
        }

        return $this->http()->withHeaders(['Authorization' => $token, 'X-APP-Key' => $settings['app_key']]);
    }

    private function baseUrl(#[\SensitiveParameter] array $settings): string
    {
        $host = $settings['sandbox'] ? 'https://tokenized.sandbox.bka.sh' : 'https://tokenized.pay.bka.sh';

        return $host.($this->usesLegacyApi($settings)
            ? '/v1.2.0-beta/tokenized/checkout'
            : '/v2/tokenized-checkout');
    }

    private function usesLegacyApi(#[\SensitiveParameter] array $settings): bool
    {
        return ($settings['api_version'] ?? 'v1') === 'v1';
    }

    private function assertPaymentResponse(array $response): void
    {
        if (isset($response['externalCode']) || isset($response['errorMessageEn'])) {
            throw ValidationException::withMessages(['gateway' => 'bKash could not confirm this payment. Check its status before trying again.']);
        }
    }

    private function assertCurrency(CheckoutAttempt $attempt): void
    {
        if ($attempt->currency !== 'BDT') {
            throw ValidationException::withMessages(['gateway' => 'bKash supports BDT payments only.']);
        }
    }
}
