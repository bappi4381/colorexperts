<?php

namespace Database\Factories;

use App\Models\PricingPlan;
use App\Models\PricingSample;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingSample>
 */
class PricingSampleFactory extends Factory
{
    protected $model = PricingSample::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pricing_plan_id' => PricingPlan::factory(),
            'pricing_node_id' => null,
            'caption' => fake()->optional()->sentence(3),
            'sort_order' => 0,
        ];
    }

    public function forGroupNode(int $nodeId): static
    {
        return $this->state(fn (): array => [
            'pricing_plan_id' => null,
            'pricing_node_id' => $nodeId,
        ]);
    }
}
