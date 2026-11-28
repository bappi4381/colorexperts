<?php

namespace Database\Factories;

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    protected $model = Menu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => Division::factory(),
            'name' => fake()->words(2, true).' Menu',
            'location' => MenuLocation::Main,
            'is_active' => true,
        ];
    }

    public function forDivision(?Division $division): static
    {
        return $this->state(fn (array $attributes): array => [
            'division_id' => $division?->id,
        ]);
    }

    public function location(MenuLocation $location): static
    {
        return $this->state(fn (array $attributes): array => [
            'location' => $location,
        ]);
    }
}
