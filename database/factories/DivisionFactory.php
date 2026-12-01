<?php

namespace Database\Factories;

use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
{
    protected $model = Division::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'url_prefix' => Str::slug($name),
            'tagline' => fake()->optional()->sentence(6),
            'accent_color' => fake()->hexColor(),
            'is_default' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
            'has_quote' => true,
            'has_payment' => true,
            'has_upload' => true,
            'cta_label' => 'Get a quote',
            'cta_url' => null,
            'pricing_page_id' => null,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
            'url_prefix' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
