<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Division;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_id' => 'CE-'.now()->format('Y').'-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'quote_request_id' => null,
            'division_id' => Division::factory(),
            'client_name' => fake()->name(),
            'client_email' => fake()->safeEmail(),
            'amount' => fake()->randomFloat(2, 25, 500),
            'currency' => 'USD',
            'status' => OrderStatus::Quoted,
        ];
    }

    public function forDivision(Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division->id,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Paid,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Cancelled,
        ]);
    }
}
