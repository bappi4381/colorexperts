<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortfolioItem>
 */
class PortfolioItemFactory extends Factory
{
    protected $model = PortfolioItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => Division::factory(),
            'title' => fake()->words(3, true),
            'category' => fake()->optional()->randomElement(['Retouching', 'Color', 'Composite', 'Web', 'App']),
            'video_url' => null,
            'sort_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function forDivision(Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division->id,
        ]);
    }

    public function video(?string $url = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'video_url' => $url ?? 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'category' => 'Video',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
