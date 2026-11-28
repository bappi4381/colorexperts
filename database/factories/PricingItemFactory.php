<?php

namespace Database\Factories;

use App\Models\PricingCategory;
use App\Models\PricingItem;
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
            'pricing_category_id' => PricingCategory::factory(),
            'label' => fake()->words(3, true),
            'price' => (string) fake()->randomFloat(2, 0.25, 50),
            'highlight' => false,
            'linked_page_id' => null,
            'sort_order' => 0,
        ];
    }
}
