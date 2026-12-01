<?php

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingNodeType;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Services\PricingService;
use Database\Seeders\DivisionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('enforces one plan per page via unique page_id', function () {
    $page = Page::factory()->create([
        'division_id' => Division::image()->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    PricingPlan::factory()->create(['page_id' => $page->id, 'division_id' => $page->division_id]);

    expect(fn () => PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $page->division_id,
    ]))->toThrow(QueryException::class);
});

it('computes starts-from in auto and manual modes', function () {
    $page = Page::factory()->create([
        'division_id' => Division::image()->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $page->division_id,
        'starts_from_mode' => PricingStartsFromMode::Auto,
        'starts_from' => '9.99',
    ]);

    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '1.25', 'sort_order' => 0]);
    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '0.49', 'sort_order' => 1]);

    expect($plan->fresh()->startsFrom())->toBe('0.49');

    $plan->update([
        'starts_from_mode' => PricingStartsFromMode::Manual,
        'starts_from' => '3.00',
    ]);

    expect($plan->fresh()->startsFrom())->toBe('3.00');
});

it('busts page cache when an item price changes', function () {
    $page = Page::factory()->create([
        'division_id' => Division::image()->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $page->division_id,
        'starts_from_mode' => PricingStartsFromMode::Auto,
    ]);

    $item = PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Simple',
        'price' => '0.49',
    ]);

    $service = app(PricingService::class);
    $first = $service->plansForPage($page);
    expect($first?->startsFrom())->toBe('0.49');

    $item->update(['price' => '0.99']);

    $second = $service->plansForPage($page);
    expect($second?->startsFrom())->toBe('0.99');
});

it('hides plans for unpublished pages everywhere', function () {
    $image = Division::image();

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Draft,
        'title' => 'Draft Service',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $image->id,
        'is_active' => true,
        'title_override' => 'Hidden Plan',
    ]);

    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '1.00']);

    PricingNode::factory()->create([
        'division_id' => $image->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'parent_id' => null,
    ]);

    $service = app(PricingService::class);

    expect($service->fromPriceForPage($page))->toBeNull()
        ->and($service->byIds([$plan->id]))->toHaveCount(0)
        ->and($service->tree($image))->toHaveCount(0);
});

it('includes a cross-division plan node in the foreign division tree', function () {
    $image = Division::image();
    $video = Division::video();

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'title' => 'Clipping Path',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $image->id,
        'title_override' => 'Clipping Path',
        'is_active' => true,
    ]);

    PricingItem::factory()->create(['pricing_plan_id' => $plan->id, 'price' => '0.49']);

    PricingNode::query()->create([
        'division_id' => $video->id,
        'parent_id' => null,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'title' => null,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $tree = app(PricingService::class)->tree($video);

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['type'])->toBe('plan')
        ->and($tree[0]['plan']->id)->toBe($plan->id);
});

it('rolls up child_pages starts-from for pricing_cards consumers', function () {
    $image = Division::image();

    $parent = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'slug' => 'services-hub',
        'template' => PageTemplate::Standard,
        'blocks' => [[
            'type' => 'pricing_cards',
            'data' => [
                'source' => 'child_pages',
                'section_title' => 'Child pricing',
            ],
        ]],
    ]);

    $childA = Page::factory()->create([
        'division_id' => $image->id,
        'parent_id' => $parent->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'slug' => 'child-a',
        'title' => 'Child A',
    ]);

    $childB = Page::factory()->create([
        'division_id' => $image->id,
        'parent_id' => $parent->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'slug' => 'child-b',
        'title' => 'Child B',
    ]);

    $planA = PricingPlan::factory()->create([
        'page_id' => $childA->id,
        'division_id' => $image->id,
        'title_override' => 'Child A Plan',
        'is_active' => true,
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $planA->id, 'price' => '2.00']);

    $planB = PricingPlan::factory()->create([
        'page_id' => $childB->id,
        'division_id' => $image->id,
        'title_override' => 'Child B Plan',
        'is_active' => true,
    ]);
    PricingItem::factory()->create(['pricing_plan_id' => $planB->id, 'price' => '0.75']);

    $this->get('/'.$parent->slug.'/')
        ->assertOk()
        ->assertSee('Child A Plan')
        ->assertSee('Child B Plan')
        ->assertSee('$2', false)
        ->assertSee('$0.75', false);
});

it('updates every consumer when one item price changes', function () {
    $image = Division::image();

    $servicePage = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'slug' => 'clipping-path-svc',
        'title' => 'Clipping Path Services',
        'blocks' => [[
            'type' => 'pricing_cards',
            'data' => ['source' => 'this_page', 'section_title' => 'This page pricing'],
        ]],
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $servicePage->id,
        'division_id' => $image->id,
        'title_override' => 'Clipping Path Services',
        'is_active' => true,
        'is_featured' => true,
    ]);

    $item = PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Simple',
        'price' => '0.49',
        'sort_order' => 0,
    ]);

    PricingNode::query()->create([
        'division_id' => $image->id,
        'parent_id' => null,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $home = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'is_home' => true,
        'slug' => 'home-image-d2',
        'blocks' => [[
            'type' => 'pricing_cards',
            'data' => [
                'source' => 'picked',
                'pricing_plan_ids' => [$plan->id],
                'section_title' => 'Home pricing',
            ],
        ]],
    ]);

    $pricingPage = Page::factory()->create([
        'division_id' => $image->id,
        'status' => PageStatus::Published,
        'published_at' => now(),
        'slug' => 'pricing-plan',
        'template' => PageTemplate::Pricing,
        'blocks' => [],
    ]);

    $this->get('/'.$servicePage->slug.'/')->assertOk()->assertSee('$0.49');
    $this->get('/')->assertOk()->assertSee('$0.49');
    $this->get('/pricing-plan/')->assertOk()->assertSee('$0.49');

    Cache::flush();
    $item->update(['price' => '1.11']);

    $this->get('/'.$servicePage->slug.'/')->assertOk()->assertSee('$1.11')->assertDontSee('$0.49');
    $this->get('/')->assertOk()->assertSee('$1.11');
    $this->get('/pricing-plan/')->assertOk()->assertSee('$1.11');
});
