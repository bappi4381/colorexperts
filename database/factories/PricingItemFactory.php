<?php

namespace Database\Factories;

use App\Models\PricingItem;
use App\Models\PricingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingItem>
 */
class PricingItemFactory extends Factory
{
    protected $model = PricingItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pricing_plan_id' => PricingPlan::factory(),
            'label' => fake()->words(3, true),
            'price' => fake()->randomFloat(2, 0.25, 50),
            'note' => null,
            'is_highlighted' => false,
            'page_id' => null,
            'sort_order' => 0,
        ];
    }
}
