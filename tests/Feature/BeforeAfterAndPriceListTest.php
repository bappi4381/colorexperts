<?php

use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingPlan;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('renders a before after grid with titles and placeholders when images are missing', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Samples Page',
        'slug' => 'samples-page',
        'blocks' => [
            [
                'type' => 'before_after_grid',
                'data' => [
                    'eyebrow' => 'Samples',
                    'section_title' => 'E-commerce product photo editing',
                    'intro_text' => 'See the difference before you order.',
                    'display_style' => 'side_by_side',
                    'items' => [
                        [
                            'title' => 'Shoe Photo Editing',
                            'before_image' => null,
                            'after_image' => null,
                            'link_mode' => 'url',
                            'link' => '/shoe-photo-editing',
                            'caption' => '',
                        ],
                    ],
                    'background' => 'white',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    $this->get('/samples-page/')
        ->assertOk()
        ->assertSee('Samples', false)
        ->assertSee('E-commerce product photo editing', false)
        ->assertSee('Shoe Photo Editing', false)
        ->assertSee('View service', false)
        ->assertSee('BEFORE', false)
        ->assertSee('AFTER', false)
        ->assertSee('[Before image]', false)
        ->assertDontSee('<img src=""', false);
});

it('renders pricing list cards with seeded plan items and prices', function () {
    $division = Division::image();

    $servicePage = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Clipping Path Services',
        'slug' => 'clipping-path-price-list',
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $servicePage->id,
        'division_id' => $division->id,
        'title_override' => 'Clipping Path',
        'unit_label' => 'per image',
        'is_active' => true,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Basic Paths',
        'price' => '0.49',
        'sort_order' => 0,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Complex Paths',
        'price' => '6.90',
        'sort_order' => 1,
    ]);

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Pricing Preview',
        'slug' => 'pricing-preview-page',
        'blocks' => [
            [
                'type' => 'pricing_cards',
                'data' => [
                    'eyebrow' => 'Pricing',
                    'section_title' => 'Simple, transparent pricing',
                    'source' => 'picked',
                    'pricing_plan_ids' => [$plan->id],
                    'free_trial_label' => 'Free Trial',
                    'quote_label' => 'Get a Quote',
                    'background' => 'light_gray',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    $this->get('/pricing-preview-page/')
        ->assertOk()
        ->assertSee('Clipping Path', false)
        ->assertSee('Starts from', false)
        ->assertSee('$0.49', false)
        ->assertSee('per image', false)
        ->assertSee('Basic Paths', false)
        ->assertSee('Complex Paths', false)
        ->assertSee('$6.90', false)
        ->assertSee('Free Trial', false)
        ->assertSee('Get a Quote', false)
        ->assertSee('ce-card', false);
});
