<?php

namespace Database\Factories;

use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingNode>
 */
class PricingNodeFactory extends Factory
{
    protected $model = PricingNode::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => Division::factory(),
            'parent_id' => null,
            'type' => PricingNodeType::Plan,
            'plan_id' => PricingPlan::factory(),
            'title' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function group(string $title = 'Group'): static
    {
        return $this->state(fn (): array => [
            'type' => PricingNodeType::Group,
            'plan_id' => null,
            'title' => $title,
        ]);
    }
}
