<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    protected $model = Testimonial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => fake()->optional()->jobTitle(),
            'country' => fake()->optional()->country(),
            'text' => fake()->paragraph(),
            'rating' => fake()->optional()->numberBetween(1, 5),
            'division_id' => null,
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

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
