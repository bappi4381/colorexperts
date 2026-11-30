<?php

namespace Database\Factories;

use App\Enums\PricingButtonMode;
use App\Enums\PricingMediaType;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingPlan>
 */
class PricingPlanFactory extends Factory
{
    protected $model = PricingPlan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'division_id' => fn (array $attributes) => Page::query()->find($attributes['page_id'])?->division_id
                ?? Division::query()->value('id'),
            'title_override' => null,
            'header_color' => '#3DA2D8',
            'media_type' => PricingMediaType::BeforeAfter,
            'video_url' => null,
            'button_mode' => PricingButtonMode::FreeTrialAndQuote,
            'starts_from_mode' => PricingStartsFromMode::Auto,
            'starts_from' => null,
            'unit_label' => 'per image',
            'daily_capacity' => '5000',
            'capacity_label' => 'images/day',
            'discount_percent' => 40,
            'is_featured' => false,
            'is_active' => true,
        ];
    }
}
