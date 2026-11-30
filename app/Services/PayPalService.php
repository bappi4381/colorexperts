<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PayPalService
{
    /**
     * @return array{id: string, status: string, links: list<array{href: string, rel: string, method?: string}>}
     */
    public function createOrder(string $referenceId, string $amount, string $currency, string $returnUrl, string $cancelUrl): array
    {
        $response = $this->client()
            ->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $referenceId,
                    'amount' => [
                        'currency_code' => strtoupper($currency),
                        'value' => $this->formatAmount($amount),
                    ],
                ]],
                'application_context' => [
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                    'user_action' => 'PAY_NOW',
                    'shipping_preference' => 'NO_SHIPPING',
                ],
            ]);

        if (! $response->successful()) {
            Log::warning('PayPal create order failed', [
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Unable to create PayPal order.');
        }

        /** @var array{id: string, status: string, links: list<array{href: string, rel: string, method?: string}>} $payload */
        $payload = $response->json();

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function captureOrder(string $paypalOrderId): array
    {
        $response = $this->client()
            ->withHeader('Prefer', 'return=representation')
            ->post('/v2/checkout/orders/'.$paypalOrderId.'/capture');

        if (! $response->successful()) {
            Log::warning('PayPal capture failed', [
                'status' => $response->status(),
                'paypal_order_id' => $paypalOrderId,
            ]);

            throw new RuntimeException('Unable to capture PayPal order.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function showOrder(string $paypalOrderId): array
    {
        $response = $this->client()->get('/v2/checkout/orders/'.$paypalOrderId);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to fetch PayPal order.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $response->json();

        return $payload;
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $body
     */
    public function verifyWebhookSignature(array $headers, array $body): bool
    {
        $webhookId = config('paypal.webhook_id');

        if (! is_string($webhookId) || $webhookId === '') {
            Log::warning('PayPal webhook verification skipped: missing webhook id.');

            return false;
        }

        $payload = [
            'auth_algo' => $headers['PAYPAL-AUTH-ALGO'] ?? $headers['paypal-auth-algo'] ?? null,
            'cert_url' => $headers['PAYPAL-CERT-URL'] ?? $headers['paypal-cert-url'] ?? null,
            'transmission_id' => $headers['PAYPAL-TRANSMISSION-ID'] ?? $headers['paypal-transmission-id'] ?? null,
            'transmission_sig' => $headers['PAYPAL-TRANSMISSION-SIG'] ?? $headers['paypal-transmission-sig'] ?? null,
            'transmission_time' => $headers['PAYPAL-TRANSMISSION-TIME'] ?? $headers['paypal-transmission-time'] ?? null,
            'webhook_id' => $webhookId,
            'webhook_event' => $body,
        ];

        if (in_array(null, [
            $payload['auth_algo'],
            $payload['cert_url'],
            $payload['transmission_id'],
            $payload['transmission_sig'],
            $payload['transmission_time'],
        ], true)) {
            return false;
        }

        $response = $this->client()->post('/v1/notifications/verify-webhook-signature', $payload);

        if (! $response->successful()) {
            Log::warning('PayPal webhook signature verification request failed', [
                'status' => $response->status(),
            ]);

            return false;
        }

        return strtoupper((string) $response->json('verification_status')) === 'SUCCESS';
    }

    public function approvalUrl(array $paypalOrder): ?string
    {
        foreach ($paypalOrder['links'] ?? [] as $link) {
            if (($link['rel'] ?? null) === 'approve' && filled($link['href'] ?? null)) {
                return (string) $link['href'];
            }
        }

        return null;
    }

    public function formatAmount(string|float|int $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('paypal.base_url'))
            ->withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function accessToken(): string
    {
        $cacheKey = 'paypal.access_token.'.config('paypal.mode');

        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $clientId = config('paypal.client_id');
        $secret = config('paypal.secret');

        if (! is_string($clientId) || $clientId === '' || ! is_string($secret) || $secret === '') {
            throw new RuntimeException('PayPal credentials are not configured.');
        }

        try {
            $response = Http::baseUrl((string) config('paypal.base_url'))
                ->withBasicAuth($clientId, $secret)
                ->asForm()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('/v1/oauth2/token', [
                    'grant_type' => 'client_credentials',
                ])
                ->throw();
        } catch (RequestException $exception) {
            Log::warning('PayPal OAuth token request failed', [
                'status' => $exception->response?->status(),
            ]);

            throw new RuntimeException('Unable to authenticate with PayPal.', 0, $exception);
        }

        $token = (string) $response->json('access_token');
        $expiresIn = max(60, (int) $response->json('expires_in', 300) - 60);

        Cache::put($cacheKey, $token, $expiresIn);

        return $token;
    }
}
