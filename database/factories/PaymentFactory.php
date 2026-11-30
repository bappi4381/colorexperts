<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'paypal_order_id' => 'PAYPAL-'.Str::upper(Str::random(12)),
            'paypal_capture_id' => null,
            'amount' => fake()->randomFloat(2, 25, 500),
            'currency' => 'USD',
            'status' => PaymentStatus::Pending,
            'payload' => null,
            'paid_at' => null,
        ];
    }

    public function forOrder(Order $order): static
    {
        return $this->state(fn (array $attributes): array => [
            'order_id' => $order->id,
            'amount' => $order->amount,
            'currency' => $order->currency,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Paid,
            'paypal_capture_id' => 'CAPTURE-'.Str::upper(Str::random(10)),
            'paid_at' => now(),
        ]);
    }
}
