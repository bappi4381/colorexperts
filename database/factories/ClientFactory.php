<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'url' => fake()->optional()->url(),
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
}
