<?php

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('renders the pricing plan template from the pricing builder tree', function () {
    $image = Division::image();

    $servicePage = Page::factory()->create([
        'division_id' => $image->id,
        'title' => 'Clipping Path Services',
        'slug' => 'clipping-path-services',
        'status' => PageStatus::Published,
        'published_at' => now(),
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $servicePage->id,
        'division_id' => $image->id,
        'title_override' => 'Clipping Path Services',
        'unit_label' => 'per image',
        'is_active' => true,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Simple',
        'price' => '0.49',
        'sort_order' => 0,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Medium',
        'price' => '1.25',
        'is_highlighted' => true,
        'sort_order' => 1,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Complex',
        'price' => '2.50',
        'sort_order' => 2,
    ]);

    $group = PricingNode::query()->create([
        'division_id' => $image->id,
        'parent_id' => null,
        'type' => PricingNodeType::Group,
        'title' => 'Image editing',
        'sort_order' => 0,
        'is_active' => true,
    ]);

    PricingNode::query()->create([
        'division_id' => $image->id,
        'parent_id' => $group->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $page = Page::factory()->create([
        'division_id' => $image->id,
        'title' => 'Pricing Plan',
        'slug' => 'pricing-plan',
        'template' => PageTemplate::Pricing,
        'excerpt' => 'Starts from 25¢ per image.',
        'status' => PageStatus::Published,
        'published_at' => now(),
        'is_home' => false,
        'blocks' => [],
    ]);

    $this->get('/'.$page->slug.'/')
        ->assertOk()
        ->assertSee('Pricing Plan')
        ->assertSee('Starts from 25¢ per image.')
        ->assertSee('Image editing')
        ->assertSee('Clipping Path Services')
        ->assertSee('Simple')
        ->assertSee('Medium')
        ->assertSee('Complex')
        ->assertSee('$0.49')
        ->assertSee('$1.25')
        ->assertSee('$2.50')
        ->assertSee('Free Trial')
        ->assertSee('Get a Quote')
        ->assertSee('Starts From', false)
        ->assertSee('data-service-price-card', false);
});
