<?php

use App\Enums\PageStatus;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Services\PricingService;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('cross-lists a plan into another division via a foreign plan node', function () {
    $image = Division::image();
    $video = Division::video();

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'title' => 'Shared Clipping Path',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $image->id,
        'title_override' => 'Shared Clipping Path',
        'is_active' => true,
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '0.49']);

    PricingNode::query()->create([
        'division_id' => $image->id,
        'parent_id' => null,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    PricingNode::query()->create([
        'division_id' => $video->id,
        'parent_id' => null,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $service = app(PricingService::class);

    $imageIds = collect($service->tree($image))->pluck('plan.id')->filter()->all();
    $videoIds = collect($service->tree($video))->pluck('plan.id')->filter()->all();

    expect($imageIds)->toContain($plan->id)
        ->and($videoIds)->toContain($plan->id);

    $otherPage = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);
    $other = PricingPlan::factory()->create([
        'page_id' => $otherPage->id,
        'division_id' => $image->id,
        'is_active' => true,
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $other->id, 'price' => '1.00']);
    PricingNode::query()->create([
        'division_id' => $image->id,
        'parent_id' => null,
        'type' => PricingNodeType::Plan,
        'plan_id' => $other->id,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $videoIdsAfter = collect($service->tree($video))->pluck('plan.id')->filter()->all();

    expect($videoIdsAfter)->not->toContain($other->id)
        ->and(collect($service->tree($image))->pluck('plan.id')->filter()->all())->toContain($other->id);
});
