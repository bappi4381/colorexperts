<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Mail\PaymentAdminNotificationMail;
use App\Mail\PaymentReceiptMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaypalWebhookEvent;
use App\Models\QuoteRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class OrderPaymentService
{
    public function __construct(public PayPalService $paypal) {}

    /**
     * @return array{payment: Payment, approval_url: string}
     */
    public function beginCheckout(Order $order, string $returnUrl, string $cancelUrl): array
    {
        if (! $order->isPayable()) {
            throw new InvalidArgumentException('This order cannot be paid.');
        }

        if (! $order->division?->has_payment) {
            throw new InvalidArgumentException('Payments are not available for this division.');
        }

        $paypalOrder = $this->paypal->createOrder(
            referenceId: $order->job_id,
            amount: (string) $order->amount,
            currency: $order->currency,
            returnUrl: $returnUrl,
            cancelUrl: $cancelUrl,
        );

        $approvalUrl = $this->paypal->approvalUrl($paypalOrder);

        if ($approvalUrl === null) {
            throw new RuntimeException('PayPal approval URL missing.');
        }

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'paypal_order_id' => $paypalOrder['id'],
            'amount' => $order->amount,
            'currency' => $order->currency,
            'status' => PaymentStatus::Pending,
            'payload' => $paypalOrder,
        ]);

        return [
            'payment' => $payment,
            'approval_url' => $approvalUrl,
        ];
    }

    public function captureApprovedPayment(string $paypalOrderId): Payment
    {
        $payment = Payment::query()
            ->with('order.division')
            ->where('paypal_order_id', $paypalOrderId)
            ->firstOrFail();

        if ($payment->status === PaymentStatus::Paid) {
            return $payment;
        }

        if (! $payment->order->isPayable()) {
            throw new InvalidArgumentException('This order cannot be paid.');
        }

        $capturePayload = $this->paypal->captureOrder($paypalOrderId);

        return $this->finalizeFromCapturePayload($payment, $capturePayload);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handleWebhookEvent(string $eventId, string $eventType, array $event): void
    {
        if (PaypalWebhookEvent::query()->where('paypal_event_id', $eventId)->exists()) {
            return;
        }

        DB::transaction(function () use ($eventId, $eventType, $event): void {
            $recorded = PaypalWebhookEvent::query()->firstOrCreate(
                ['paypal_event_id' => $eventId],
                [
                    'event_type' => $eventType,
                    'payload' => $event,
                ],
            );

            if ($recorded->processed_at !== null) {
                return;
            }

            match ($eventType) {
                'PAYMENT.CAPTURE.COMPLETED' => $this->handleCaptureCompleted($event),
                'PAYMENT.CAPTURE.DENIED' => $this->handleCaptureDenied($event),
                'PAYMENT.CAPTURE.REFUNDED' => $this->handleCaptureRefunded($event),
                default => null,
            };

            $recorded->forceFill([
                'event_type' => $eventType,
                'payload' => $event,
                'processed_at' => now(),
            ])->save();
        });
    }

    /**
     * @param  array<string, mixed>  $capturePayload
     */
    public function finalizeFromCapturePayload(Payment $payment, array $capturePayload): Payment
    {
        $capture = $this->extractCapture($capturePayload);
        $status = strtoupper((string) ($capture['status'] ?? $capturePayload['status'] ?? ''));

        if ($status !== 'COMPLETED') {
            $payment->forceFill([
                'status' => PaymentStatus::Failed,
                'payload' => $capturePayload,
            ])->save();

            throw new RuntimeException('PayPal capture was not completed.');
        }

        $capturedAmount = $this->paypal->formatAmount((string) data_get($capture, 'amount.value', ''));
        $capturedCurrency = strtoupper((string) data_get($capture, 'amount.currency_code', ''));
        $expectedAmount = $this->paypal->formatAmount((string) $payment->order->amount);
        $expectedCurrency = strtoupper($payment->order->currency);

        if ($capturedAmount !== $expectedAmount || $capturedCurrency !== $expectedCurrency) {
            Log::warning('PayPal capture amount mismatch', [
                'payment_id' => $payment->id,
                'job_id' => $payment->order->job_id,
                'expected_amount' => $expectedAmount,
                'captured_amount' => $capturedAmount,
                'expected_currency' => $expectedCurrency,
                'captured_currency' => $capturedCurrency,
            ]);

            $payment->forceFill([
                'status' => PaymentStatus::Failed,
                'payload' => $capturePayload,
                'paypal_capture_id' => $capture['id'] ?? null,
            ])->save();

            throw new RuntimeException('Captured amount does not match the invoice.');
        }

        return $this->markPaid(
            payment: $payment,
            captureId: (string) ($capture['id'] ?? ''),
            payload: $capturePayload,
        );
    }

    /**
     * @return array{order: Order, job_id: string}
     */
    public function createInvoiceFromQuote(QuoteRequest $quoteRequest, string $amount, string $currency = 'USD'): array
    {
        return DB::transaction(function () use ($quoteRequest, $amount, $currency): array {
            $quoteRequest->refresh();

            $jobId = $quoteRequest->job_id ?: Order::generateJobId();

            $order = Order::query()->create([
                'job_id' => $jobId,
                'quote_request_id' => $quoteRequest->id,
                'division_id' => $quoteRequest->division_id,
                'client_name' => $quoteRequest->name,
                'client_email' => $quoteRequest->email,
                'amount' => $this->paypal->formatAmount($amount),
                'currency' => strtoupper($currency),
                'status' => OrderStatus::Quoted,
            ]);

            $quoteRequest->forceFill([
                'job_id' => $jobId,
                'status' => QuoteStatus::Quoted,
            ])->save();

            return [
                'order' => $order,
                'job_id' => $jobId,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Payment $payment, string $captureId, array $payload): Payment
    {
        return DB::transaction(function () use ($payment, $captureId, $payload): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Paid && $order->status === OrderStatus::Paid) {
                return $lockedPayment;
            }

            $lockedPayment->forceFill([
                'paypal_capture_id' => $captureId !== '' ? $captureId : $lockedPayment->paypal_capture_id,
                'status' => PaymentStatus::Paid,
                'payload' => $payload,
                'paid_at' => now(),
            ])->save();

            $order->forceFill([
                'status' => OrderStatus::Paid,
            ])->save();

            if ($order->quote_request_id) {
                QuoteRequest::query()
                    ->whereKey($order->quote_request_id)
                    ->update(['status' => QuoteStatus::Paid]);
            }

            $lockedPayment->loadMissing('order.division');

            $this->sendReceiptEmails($lockedPayment);

            return $lockedPayment;
        });
    }

    private function sendReceiptEmails(Payment $payment): void
    {
        try {
            Mail::to($payment->order->client_email)
                ->send(new PaymentReceiptMail($payment));

            $adminEmail = config('paypal.notification_email');

            if (is_string($adminEmail) && $adminEmail !== '') {
                Mail::to($adminEmail)
                    ->send(new PaymentAdminNotificationMail($payment));
            }
        } catch (Throwable $exception) {
            Log::warning('Payment receipt email failed', [
                'payment_id' => $payment->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleCaptureCompleted(array $event): void
    {
        $paypalOrderId = (string) data_get($event, 'resource.supplementary_data.related_ids.order_id', '');
        $captureId = (string) data_get($event, 'resource.id', '');

        $payment = null;

        if ($paypalOrderId !== '') {
            $payment = Payment::query()->where('paypal_order_id', $paypalOrderId)->first();
        }

        if ($payment === null && $captureId !== '') {
            $payment = Payment::query()->where('paypal_capture_id', $captureId)->first();
        }

        if ($payment === null) {
            Log::info('PayPal capture webhook for unknown payment', [
                'paypal_order_id' => $paypalOrderId,
                'capture_id' => $captureId,
            ]);

            return;
        }

        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        $resource = (array) data_get($event, 'resource', []);
        $synthetic = [
            'id' => $payment->paypal_order_id,
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'payments' => [
                    'captures' => [$resource],
                ],
            ]],
        ];

        try {
            $this->finalizeFromCapturePayload($payment, $synthetic);
        } catch (Throwable $exception) {
            Log::warning('PayPal webhook capture finalize failed', [
                'payment_id' => $payment->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleCaptureDenied(array $event): void
    {
        $captureId = (string) data_get($event, 'resource.id', '');
        $paypalOrderId = (string) data_get($event, 'resource.supplementary_data.related_ids.order_id', '');

        $payment = Payment::query()
            ->when($paypalOrderId !== '', fn ($query) => $query->where('paypal_order_id', $paypalOrderId))
            ->when($paypalOrderId === '' && $captureId !== '', fn ($query) => $query->where('paypal_capture_id', $captureId))
            ->first();

        if ($payment === null || $payment->status === PaymentStatus::Paid) {
            return;
        }

        $payment->forceFill([
            'status' => PaymentStatus::Failed,
            'paypal_capture_id' => $captureId !== '' ? $captureId : $payment->paypal_capture_id,
            'payload' => $event,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleCaptureRefunded(array $event): void
    {
        $captureId = $this->resolveRefundedCaptureId($event);

        $payment = null;

        if ($captureId !== '') {
            $payment = Payment::query()->where('paypal_capture_id', $captureId)->first();
        }

        if ($payment === null) {
            $paypalOrderId = (string) data_get($event, 'resource.supplementary_data.related_ids.order_id', '');

            if ($paypalOrderId !== '') {
                $payment = Payment::query()->where('paypal_order_id', $paypalOrderId)->first();
            }
        }

        if ($payment === null) {
            return;
        }

        DB::transaction(function () use ($payment, $event, $captureId): void {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->forceFill([
                'status' => PaymentStatus::Refunded,
                'paypal_capture_id' => $captureId !== '' ? $captureId : $lockedPayment->paypal_capture_id,
                'payload' => $event,
            ])->save();

            $order->forceFill([
                'status' => OrderStatus::Refunded,
            ])->save();

            if ($order->quote_request_id) {
                QuoteRequest::query()
                    ->whereKey($order->quote_request_id)
                    ->update(['status' => QuoteStatus::Refunded]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function resolveRefundedCaptureId(array $event): string
    {
        $fromRelated = (string) data_get($event, 'resource.supplementary_data.related_ids.capture_id', '');

        if ($fromRelated !== '') {
            return $fromRelated;
        }

        $links = data_get($event, 'resource.links', []);

        if (! is_array($links)) {
            return '';
        }

        foreach ($links as $link) {
            if (! is_array($link) || ($link['rel'] ?? null) !== 'up') {
                continue;
            }

            $href = (string) ($link['href'] ?? '');

            if ($href !== '' && preg_match('#/captures/([A-Z0-9]+)#i', $href, $matches) === 1) {
                return $matches[1];
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $capturePayload
     * @return array<string, mixed>
     */
    private function extractCapture(array $capturePayload): array
    {
        $captures = data_get($capturePayload, 'purchase_units.0.payments.captures');

        if (is_array($captures) && $captures !== []) {
            /** @var array<string, mixed> $first */
            $first = $captures[0];

            return $first;
        }

        if (isset($capturePayload['id'], $capturePayload['amount'])) {
            return $capturePayload;
        }

        return [];
    }
}
