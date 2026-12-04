<?php

use App\Enums\PageTemplate;
use App\Enums\PricingDisplayStyle;
use App\Enums\PricingNodeType;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingNode;
use App\Models\PricingPlan;
use App\Models\PricingSample;
use App\Models\PricingTier;
use App\Services\PricingService;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

/**
 * @return array{0: Page, 1: list<Page>}
 */
function makeServiceCardHome(array $titles = ['Alpha Service', 'Beta Service', 'Gamma Service']): array
{
    $division = Division::image();
    $pages = [];

    foreach ($titles as $index => $title) {
        $slug = str($title)->slug()->toString().'-'.uniqid();

        $page = Page::factory()->forDivision($division)->published()->create([
            'title' => $title,
            'slug' => $slug,
            'template' => PageTemplate::ImageService,
        ]);

        $plan = PricingPlan::factory()->create([
            'page_id' => $page->id,
            'division_id' => $division->id,
            'title_override' => $title,
            'unit_label' => 'per image',
            'is_active' => true,
            'display_style' => PricingDisplayStyle::List,
        ]);

        PricingItem::factory()->create([
            'pricing_plan_id' => $plan->id,
            'label' => $title.' Basic',
            'price' => number_format(0.49 + $index, 2, '.', ''),
            'sort_order' => 0,
        ]);

        PricingItem::factory()->create([
            'pricing_plan_id' => $plan->id,
            'label' => $title.' Complex',
            'price' => number_format(1.49 + $index, 2, '.', ''),
            'sort_order' => 1,
        ]);

        $pages[] = $page->fresh(['pricingPlan.items']);
    }

    $orderedIds = array_map(static fn (Page $page): int => $page->id, array_reverse($pages));

    $home = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Home',
        'slug' => 'service-cards-home-'.uniqid(),
        'template' => PageTemplate::Home,
        'is_home' => false,
        'blocks' => [
            [
                'type' => 'service_price_cards',
                'data' => [
                    'eyebrow' => 'Pricing',
                    'section_title' => 'Simple, transparent pricing',
                    'intro_text' => 'Card intro',
                    'page_ids' => $orderedIds,
                    'layout' => 'grid',
                    'max_rows' => 4,
                    'show_samples' => true,
                    'background' => 'light_gray',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    return [$home, $pages];
}

it('renders selected service pages in the chosen order', function () {
    [$home] = makeServiceCardHome();

    $html = $this->get('/'.$home->slug.'/')->assertOk()->getContent();

    expect($html)
        ->toContain('data-type="service_price_cards"')
        ->toContain('Gamma Service')
        ->toContain('Beta Service')
        ->toContain('Alpha Service');

    $gammaPos = strpos($html, 'Gamma Service');
    $betaPos = strpos($html, 'Beta Service');
    $alphaPos = strpos($html, 'Alpha Service');

    expect($gammaPos)->toBeLessThan($betaPos)
        ->and($betaPos)->toBeLessThan($alphaPos);
});

it('reads card data from the page plan not the block', function () {
    [$home, $pages] = makeServiceCardHome(['Clipping Path Demo']);
    $page = $pages[0];

    $this->get('/'.$home->slug.'/')
        ->assertOk()
        ->assertSee('Clipping Path Demo Basic', false)
        ->assertSee('$0.49', false)
        ->assertSee('per image', false)
        ->assertSee('service='.$page->slug, false);
});

it('does not grow plan queries when rendering six service cards', function () {
    $titles = [
        'Service One',
        'Service Two',
        'Service Three',
        'Service Four',
        'Service Five',
        'Service Six',
    ];

    [$home] = makeServiceCardHome($titles);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get('/'.$home->slug.'/')->assertOk();

    $queries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql): bool => str_contains(strtolower($sql), 'pricing_'))
        ->values();

    expect($queries->count())->toBeLessThanOrEqual(12);
});

it('hides the sample area when no usable sample exists', function () {
    [$home, $pages] = makeServiceCardHome(['No Sample Service']);
    $plan = $pages[0]->pricingPlan;
    PricingSample::factory()->create([
        'pricing_plan_id' => $plan->id,
        'caption' => 'Empty placeholder',
        'sort_order' => 0,
    ]);

    $html = $this->get('/'.$home->slug.'/')->assertOk()->getContent();

    expect($html)
        ->toContain('No Sample Service')
        ->not->toContain('data-before-after');
});

it('hides price rows and shows only Get a Quote when the plan is missing', function () {
    $division = Division::image();

    $page = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Quote Only Service',
        'slug' => 'quote-only-service',
        'template' => PageTemplate::ImageService,
    ]);

    $home = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Home Quote Only',
        'slug' => 'home-quote-only',
        'template' => PageTemplate::Home,
        'is_home' => false,
        'blocks' => [
            [
                'type' => 'service_price_cards',
                'data' => [
                    'section_title' => 'Pricing',
                    'page_ids' => [$page->id],
                    'layout' => 'grid',
                    'max_rows' => 4,
                    'show_samples' => true,
                    'background' => 'white',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    $html = $this->get('/'.$home->slug.'/')->assertOk()->getContent();

    expect($html)
        ->toContain('Quote Only Service')
        ->toContain('Get a Quote')
        ->toContain('service=quote-only-service')
        ->not->toContain('Starts From')
        ->not->toContain('Free Trial');
});

it('renders Basic Medium Advanced rows for tier plans', function () {
    $division = Division::image();

    $page = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Video Edit Card',
        'slug' => 'video-edit-card',
        'template' => PageTemplate::VideoService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $page->id,
        'division_id' => $division->id,
        'title_override' => 'Video Edit Card',
        'display_style' => PricingDisplayStyle::Tiers,
        'unit_label' => 'per hour',
        'is_active' => true,
    ]);

    foreach ([['Basic', '15'], ['Medium', '20'], ['Advanced', '25']] as $index => [$name, $price]) {
        PricingTier::factory()->create([
            'pricing_plan_id' => $plan->id,
            'name' => $name,
            'price' => $price,
            'unit' => '/hour',
            'is_featured' => $name === 'Medium',
            'sort_order' => $index,
        ]);
    }

    $home = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Tier Home',
        'slug' => 'tier-home',
        'template' => PageTemplate::Home,
        'blocks' => [
            [
                'type' => 'service_price_cards',
                'data' => [
                    'section_title' => 'Tiers',
                    'page_ids' => [$page->id],
                    'layout' => 'grid',
                    'max_rows' => 4,
                    'show_samples' => false,
                    'background' => 'white',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    $this->get('/'.$home->slug.'/')
        ->assertOk()
        ->assertSee('Basic', false)
        ->assertSee('Medium', false)
        ->assertSee('Advanced', false)
        ->assertSee('$15.00', false)
        ->assertSee('$20.00', false)
        ->assertSee('$25.00', false);
});

it('uses the same service price card on the Price page', function () {
    $division = Division::image();

    $servicePage = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Price Page Service',
        'slug' => 'price-page-service',
        'template' => PageTemplate::ImageService,
    ]);

    $plan = PricingPlan::factory()->create([
        'page_id' => $servicePage->id,
        'division_id' => $division->id,
        'title_override' => 'Price Page Service',
        'is_active' => true,
        'display_style' => PricingDisplayStyle::List,
    ]);

    PricingItem::factory()->create([
        'pricing_plan_id' => $plan->id,
        'label' => 'Listed Row',
        'price' => '0.75',
    ]);

    $group = PricingNode::query()->create([
        'division_id' => $division->id,
        'parent_id' => null,
        'type' => PricingNodeType::Group,
        'title' => 'Group',
        'sort_order' => 0,
        'is_active' => true,
    ]);

    PricingNode::query()->create([
        'division_id' => $division->id,
        'parent_id' => $group->id,
        'type' => PricingNodeType::Plan,
        'plan_id' => $plan->id,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Pricing',
        'slug' => 'pricing-with-cards',
        'template' => PageTemplate::Pricing,
        'blocks' => [],
    ]);

    $this->get('/pricing-with-cards/')
        ->assertOk()
        ->assertSee('data-service-price-card', false)
        ->assertSee('Price Page Service', false)
        ->assertSee('Listed Row', false)
        ->assertSee('$0.75', false);
});

it('updates the home card after a service plan price change and cache clear', function () {
    [$home, $pages] = makeServiceCardHome(['Cache Bust Service']);
    $item = $pages[0]->pricingPlan->items->first();

    $this->get('/'.$home->slug.'/')->assertOk()->assertSee('$0.49', false);

    $item->update(['price' => '9.99']);
    app(PricingService::class)->forgetPlan($pages[0]->pricingPlan->fresh());

    $this->get('/'.$home->slug.'/')
        ->assertOk()
        ->assertSee('$9.99', false)
        ->assertSee('Cache Bust Service', false);
});

it('puts the service slug on Free Trial and Get a Quote links', function () {
    [$home, $pages] = makeServiceCardHome(['Prefill Service']);

    $html = $this->get('/'.$home->slug.'/')->assertOk()->getContent();

    expect(substr_count($html, 'service='.$pages[0]->slug))->toBeGreaterThanOrEqual(2);
});
