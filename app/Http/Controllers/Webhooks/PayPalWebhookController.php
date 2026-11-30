<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\OrderPaymentService;
use App\Services\PayPalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PayPalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPalService $paypal, OrderPaymentService $payments): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        $headers = [
            'PAYPAL-AUTH-ALGO' => (string) $request->header('PAYPAL-AUTH-ALGO', ''),
            'PAYPAL-CERT-URL' => (string) $request->header('PAYPAL-CERT-URL', ''),
            'PAYPAL-TRANSMISSION-ID' => (string) $request->header('PAYPAL-TRANSMISSION-ID', ''),
            'PAYPAL-TRANSMISSION-SIG' => (string) $request->header('PAYPAL-TRANSMISSION-SIG', ''),
            'PAYPAL-TRANSMISSION-TIME' => (string) $request->header('PAYPAL-TRANSMISSION-TIME', ''),
        ];

        if (! $paypal->verifyWebhookSignature($headers, $payload)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $eventId = (string) ($payload['id'] ?? '');
        $eventType = (string) ($payload['event_type'] ?? '');

        if ($eventId === '' || $eventType === '') {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        try {
            $payments->handleWebhookEvent($eventId, $eventType, $payload);
        } catch (Throwable $exception) {
            Log::warning('PayPal webhook processing failed', [
                'event_id' => $eventId,
                'event_type' => $eventType,
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Processing failed'], 500);
        }

        return response()->json(['status' => 'ok']);
    }
}
