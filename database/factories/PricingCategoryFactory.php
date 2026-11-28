<?php

namespace Database\Factories;

use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Models\Division;
use App\Models\PricingCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingCategory>
 */
class PricingCategoryFactory extends Factory
{
    protected $model = PricingCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(2, true),
            'header_color' => fake()->hexColor(),
            'division_id' => null,
            'starts_from_price' => (string) fake()->randomFloat(2, 0.25, 20),
            'unit_label' => 'per image',
            'daily_capacity' => (string) fake()->numberBetween(50, 500),
            'capacity_label' => 'images / day',
            'discount_percent' => fake()->optional()->numberBetween(5, 30),
            'media_type' => PricingMediaType::BeforeAfter,
            'video_url' => null,
            'button_mode' => PricingButtonMode::FreeTrialAndQuote,
            'linked_page_id' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function forDivision(Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division->id,
        ]);
    }
}
