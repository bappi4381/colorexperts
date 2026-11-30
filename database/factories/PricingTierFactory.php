<?php

namespace Database\Factories;

use App\Models\PricingPlan;
use App\Models\PricingTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingTier>
 */
class PricingTierFactory extends Factory
{
    protected $model = PricingTier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pricing_plan_id' => PricingPlan::factory(),
            'name' => fake()->randomElement(['Basic', 'Medium', 'Advanced']),
            'price' => (string) fake()->numberBetween(10, 30),
            'unit' => '/hour',
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }
}
