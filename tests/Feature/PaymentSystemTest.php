<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Livewire\PaymentForm;
use App\Mail\PaymentAdminNotificationMail;
use App\Mail\PaymentReceiptMail;
use App\Models\Division;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaypalWebhookEvent;
use App\Models\QuoteRequest;
use App\Services\OrderPaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    Config::set('paypal.mode', 'sandbox');
    Config::set('paypal.client_id', 'test-client');
    Config::set('paypal.secret', 'test-secret');
    Config::set('paypal.webhook_id', 'WH-TEST');
    Config::set('paypal.base_url', 'https://api-m.sandbox.paypal.com');
    Config::set('paypal.notification_email', 'payments@example.com');
});

function fakePayPalAuth(): void
{
    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
    ]);
}

it('returns 404 for it payment pages and 200 for image and video', function () {
    $this->get('/it/payment')->assertNotFound();
    $this->get('/payment')->assertOk()->assertSee('Pay an invoice', false);
    $this->get('/video/payment')->assertOk()->assertSee('Pay an invoice', false);
});

it('marks the order paid on a successful capture', function () {
    Mail::fake();
    Http::preventStrayRequests();

    $image = Division::image();
    $order = Order::factory()->forDivision($image)->create([
        'amount' => 125.50,
        'currency' => 'USD',
        'status' => OrderStatus::Quoted,
        'job_id' => 'CE-2026-00042',
    ]);

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
            'id' => 'PAYPAL-ORDER-1',
            'status' => 'CREATED',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-1'],
            ],
        ]),
        'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-ORDER-1/capture' => Http::response([
            'id' => 'PAYPAL-ORDER-1',
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'payments' => [
                    'captures' => [[
                        'id' => 'CAPTURE-1',
                        'status' => 'COMPLETED',
                        'amount' => [
                            'currency_code' => 'USD',
                            'value' => '125.50',
                        ],
                    ]],
                ],
            ]],
        ]),
    ]);

    Livewire::test(PaymentForm::class, ['division' => $image])
        ->set('job_id', 'CE-2026-00042')
        ->call('lookup')
        ->assertHasNoErrors()
        ->assertSet('lookedUp', true)
        ->assertSet('amountDisplay', '125.50')
        ->call('pay')
        ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PAYPAL-ORDER-1');

    expect(Payment::query()->where('paypal_order_id', 'PAYPAL-ORDER-1')->exists())->toBeTrue();

    $this->get('/payment/paypal/return?token=PAYPAL-ORDER-1')
        ->assertRedirect('/payment/success');

    $order->refresh();
    $payment = Payment::query()->where('paypal_order_id', 'PAYPAL-ORDER-1')->first();

    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($payment?->status)->toBe(PaymentStatus::Paid)
        ->and($payment?->paypal_capture_id)->toBe('CAPTURE-1');

    Mail::assertQueued(PaymentReceiptMail::class);
    Mail::assertQueued(PaymentAdminNotificationMail::class);
});

it('does not mark paid when captured amount mismatches', function () {
    Http::preventStrayRequests();

    $image = Division::image();
    $order = Order::factory()->forDivision($image)->create([
        'amount' => 100.00,
        'currency' => 'USD',
        'status' => OrderStatus::Quoted,
    ]);

    $payment = Payment::factory()->forOrder($order)->create([
        'paypal_order_id' => 'PAYPAL-ORDER-MISMATCH',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v2/checkout/orders/PAYPAL-ORDER-MISMATCH/capture' => Http::response([
            'id' => 'PAYPAL-ORDER-MISMATCH',
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'payments' => [
                    'captures' => [[
                        'id' => 'CAPTURE-BAD',
                        'status' => 'COMPLETED',
                        'amount' => [
                            'currency_code' => 'USD',
                            'value' => '1.00',
                        ],
                    ]],
                ],
            ]],
        ]),
    ]);

    $this->get('/payment/paypal/return?token=PAYPAL-ORDER-MISMATCH')
        ->assertRedirect('/payment/failed');

    expect($order->fresh()->status)->toBe(OrderStatus::Quoted)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Failed);
});

it('rejects invalid webhook signatures with 400', function () {
    Http::preventStrayRequests();

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'FAILURE',
        ]),
    ]);

    $this->postJson('/webhooks/paypal', [
        'id' => 'WH-EVENT-1',
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [],
    ], [
        'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
        'PAYPAL-CERT-URL' => 'https://api.paypal.com/cert',
        'PAYPAL-TRANSMISSION-ID' => 'tx-1',
        'PAYPAL-TRANSMISSION-SIG' => 'sig',
        'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
    ])->assertStatus(400);
});

it('processes a duplicate webhook event only once', function () {
    Http::preventStrayRequests();
    Mail::fake();

    $image = Division::image();
    $order = Order::factory()->forDivision($image)->create([
        'amount' => 50.00,
        'currency' => 'USD',
        'status' => OrderStatus::Quoted,
    ]);

    Payment::factory()->forOrder($order)->create([
        'paypal_order_id' => 'PAYPAL-ORDER-WH',
        'status' => PaymentStatus::Pending,
    ]);

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'SUCCESS',
        ]),
    ]);

    $payload = [
        'id' => 'WH-EVENT-DUP',
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [
            'id' => 'CAPTURE-WH-1',
            'status' => 'COMPLETED',
            'amount' => [
                'currency_code' => 'USD',
                'value' => '50.00',
            ],
            'supplementary_data' => [
                'related_ids' => [
                    'order_id' => 'PAYPAL-ORDER-WH',
                ],
            ],
        ],
    ];

    $headers = [
        'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
        'PAYPAL-CERT-URL' => 'https://api.paypal.com/cert',
        'PAYPAL-TRANSMISSION-ID' => 'tx-dup',
        'PAYPAL-TRANSMISSION-SIG' => 'sig',
        'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
    ];

    $this->postJson('/webhooks/paypal', $payload, $headers)->assertOk();
    $this->postJson('/webhooks/paypal', $payload, $headers)->assertOk();

    expect(PaypalWebhookEvent::query()->where('paypal_event_id', 'WH-EVENT-DUP')->count())->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(Payment::query()->where('paypal_order_id', 'PAYPAL-ORDER-WH')->first()?->status)->toBe(PaymentStatus::Paid);

    Mail::assertQueued(PaymentReceiptMail::class, 1);
});

it('blocks a second payment attempt on an already paid order', function () {
    $image = Division::image();
    Order::factory()->forDivision($image)->paid()->create([
        'job_id' => 'CE-2026-00999',
        'amount' => 40.00,
    ]);

    Livewire::test(PaymentForm::class, ['division' => $image])
        ->set('job_id', 'CE-2026-00999')
        ->call('lookup')
        ->assertHasErrors(['job_id']);
});

it('creates an invoice from a quote request', function () {
    $image = Division::image();
    $quote = QuoteRequest::factory()->forDivision($image)->create([
        'name' => 'Invoice Client',
        'email' => 'invoice@example.com',
    ]);

    $result = app(OrderPaymentService::class)->createInvoiceFromQuote($quote, '88.25', 'USD');

    expect($result['job_id'])->toStartWith('CE-')
        ->and($result['job_id'])->toMatch('/^CE-\d{4}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{6}$/')
        ->and($result['order']->amount)->toBe('88.25')
        ->and($quote->fresh()->job_id)->toBe($result['job_id'])
        ->and($quote->fresh()->status->value)->toBe('quoted');
});

it('masks the client name after a payment job id lookup', function () {
    $image = Division::image();
    Order::factory()->forDivision($image)->create([
        'job_id' => 'CE-2026-7K3F9Q',
        'client_name' => 'Ada Lovelace',
        'amount' => 55.00,
        'status' => OrderStatus::Quoted,
    ]);

    Livewire::test(PaymentForm::class, ['division' => $image])
        ->set('job_id', 'CE-2026-7K3F9Q')
        ->call('lookup')
        ->assertHasNoErrors()
        ->assertSet('amountDisplay', '55.00')
        ->assertSet('clientNameDisplay', 'A*** L***')
        ->assertDontSee('Ada Lovelace', false);
});

it('marks payment order and quote refunded from a realistic capture refunded webhook', function () {
    Http::preventStrayRequests();

    $image = Division::image();
    $quote = QuoteRequest::factory()->forDivision($image)->create([
        'status' => QuoteStatus::Paid,
    ]);
    $order = Order::factory()->forDivision($image)->create([
        'quote_request_id' => $quote->id,
        'amount' => 75.00,
        'currency' => 'USD',
        'status' => OrderStatus::Paid,
    ]);
    Payment::factory()->forOrder($order)->create([
        'paypal_order_id' => 'PAYPAL-ORDER-REFUND',
        'paypal_capture_id' => 'CAPTURE-REFUND-1',
        'status' => PaymentStatus::Paid,
    ]);

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'SUCCESS',
        ]),
    ]);

    $payload = [
        'id' => 'WH-EVENT-REFUND',
        'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
        'resource' => [
            'id' => 'REFUND-1',
            'status' => 'COMPLETED',
            'amount' => [
                'currency_code' => 'USD',
                'value' => '75.00',
            ],
            'links' => [
                [
                    'rel' => 'self',
                    'href' => 'https://api-m.sandbox.paypal.com/v2/payments/refunds/REFUND-1',
                ],
                [
                    'rel' => 'up',
                    'href' => 'https://api-m.sandbox.paypal.com/v2/payments/captures/CAPTURE-REFUND-1',
                ],
            ],
            'supplementary_data' => [
                'related_ids' => [
                    'order_id' => 'PAYPAL-ORDER-REFUND',
                ],
            ],
        ],
    ];

    $this->postJson('/webhooks/paypal', $payload, [
        'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
        'PAYPAL-CERT-URL' => 'https://api.paypal.com/cert',
        'PAYPAL-TRANSMISSION-ID' => 'tx-refund',
        'PAYPAL-TRANSMISSION-SIG' => 'sig',
        'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
    ])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded)
        ->and(Payment::query()->where('paypal_order_id', 'PAYPAL-ORDER-REFUND')->first()?->status)->toBe(PaymentStatus::Refunded)
        ->and($quote->fresh()->status)->toBe(QuoteStatus::Refunded);
});

it('resolves refunded capture id from supplementary related ids', function () {
    Http::preventStrayRequests();

    $image = Division::image();
    $order = Order::factory()->forDivision($image)->create([
        'amount' => 40.00,
        'currency' => 'USD',
        'status' => OrderStatus::Paid,
    ]);
    Payment::factory()->forOrder($order)->create([
        'paypal_order_id' => 'PAYPAL-ORDER-REFUND-2',
        'paypal_capture_id' => 'CAPTURE-RELATED-2',
        'status' => PaymentStatus::Paid,
    ]);

    Http::fake([
        'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'access-token',
            'expires_in' => 3600,
        ]),
        'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'SUCCESS',
        ]),
    ]);

    $this->postJson('/webhooks/paypal', [
        'id' => 'WH-EVENT-REFUND-RELATED',
        'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
        'resource' => [
            'id' => 'REFUND-2',
            'status' => 'COMPLETED',
            'links' => [
                [
                    'rel' => 'self',
                    'href' => 'https://api-m.sandbox.paypal.com/v2/payments/refunds/REFUND-2',
                ],
            ],
            'supplementary_data' => [
                'related_ids' => [
                    'capture_id' => 'CAPTURE-RELATED-2',
                    'order_id' => 'PAYPAL-ORDER-REFUND-2',
                ],
            ],
        ],
    ], [
        'PAYPAL-AUTH-ALGO' => 'SHA256withRSA',
        'PAYPAL-CERT-URL' => 'https://api.paypal.com/cert',
        'PAYPAL-TRANSMISSION-ID' => 'tx-refund-2',
        'PAYPAL-TRANSMISSION-SIG' => 'sig',
        'PAYPAL-TRANSMISSION-TIME' => now()->toIso8601String(),
    ])->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded)
        ->and(Payment::query()->where('paypal_capture_id', 'CAPTURE-RELATED-2')->first()?->status)->toBe(PaymentStatus::Refunded);
});
