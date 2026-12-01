<?php

use App\Enums\PageTemplate;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingStartsFromMode;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingPlan;
use App\Services\PricingService;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class]);
});

it('computes services_grid page-card prices from plan startsFrom and updates when items change', function () {
    $image = Division::image();

    $service = Page::factory()->forDivision($image)->published()->create([
        'title' => 'Image Masking',
        'slug' => 'photoshop-masking-services',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    $plan = PricingPlan::query()->create([
        'page_id' => $service->id,
        'division_id' => $image->id,
        'title_override' => 'Image Masking',
        'starts_from_mode' => PricingStartsFromMode::Auto,
        'starts_from' => null,
        'unit_label' => 'per image',
        'is_active' => true,
        'display_style' => PricingDisplayStyle::List,
    ]);

    PricingItem::query()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Hair masking',
        'price' => '1.49',
        'sort_order' => 0,
    ]);

    $home = Page::factory()->forDivision($image)->published()->create([
        'title' => 'Home',
        'slug' => 'image-home-services-grid',
        'template' => PageTemplate::Home,
        'is_home' => true,
        'blocks' => [
            [
                'type' => 'services_grid',
                'data' => [
                    'eyebrow' => 'Services',
                    'section_title' => 'Our services',
                    'intro_text' => '',
                    'cards' => [
                        [
                            'mode' => 'page',
                            'page_id' => $service->id,
                            'title' => 'Image Masking',
                            'description' => 'Fine edges.',
                            'price_from' => 'From $9.99 per image',
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Image Masking', false)
        ->assertSee('From $1.49 per image', false)
        ->assertDontSee('From $9.99 per image', false)
        ->assertSee('/photoshop-masking-services/', false);

    PricingItem::query()->where('pricing_plan_id', $plan->id)->update(['price' => '2.25']);
    app(PricingService::class)->forgetPlan($plan->fresh(['items', 'nodes']));

    $this->get('/')
        ->assertOk()
        ->assertSee('From $2.25 per image', false)
        ->assertDontSee('From $1.49 per image', false);
});

it('hides the price on page cards when no plan is linked', function () {
    $image = Division::image();

    $service = Page::factory()->forDivision($image)->published()->create([
        'title' => 'No Plan Service',
        'slug' => 'no-plan-service-card',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'Home',
        'slug' => 'image-home-no-plan',
        'template' => PageTemplate::Home,
        'is_home' => true,
        'blocks' => [
            [
                'type' => 'services_grid',
                'data' => [
                    'section_title' => 'Services',
                    'cards' => [
                        [
                            'mode' => 'page',
                            'page_id' => $service->id,
                            'title' => 'No Plan Service',
                            'description' => 'Missing plan.',
                            'price_from' => 'From $5.00 per image',
                        ],
                    ],
                ],
            ],
        ],
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('No Plan Service', false)
        ->assertDontSee('From $5.00 per image', false)
        ->assertDontSee('From $', false);
});
