<?php

use App\Enums\PageTemplate;
use App\Enums\PricingDisplayStyle;
use App\Models\Division;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\PricingTier;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class]);
});

it('renders tiers in order with the featured tier marked', function () {
    $video = Division::video();

    $page = Page::factory()->forDivision($video)->published()->create([
        'title' => 'Video Editing',
        'slug' => 'video-editing-tiers-test',
        'template' => PageTemplate::Service,
    ]);

    $plan = PricingPlan::factory()->forDivision($video)->tiersStyle()->create([
        'page_id' => $page->id,
        'title_override' => 'Video Editing',
        'is_active' => true,
    ]);

    foreach ([
        ['Basic', '15', false, 0],
        ['Medium', '20', true, 1],
        ['Advanced', '25', false, 2],
    ] as [$name, $price, $featured, $order]) {
        PricingTier::factory()->create([
            'pricing_plan_id' => $plan->id,
            'name' => $name,
            'price' => $price,
            'unit' => '/hour',
            'is_featured' => $featured,
            'sort_order' => $order,
        ]);
    }

    $html = $this->get('/'.$page->slug.'/')->assertOk()->getContent();

    expect($html)->toContain('Basic')
        ->and($html)->toContain('Medium')
        ->and($html)->toContain('Advanced')
        ->and($html)->toContain('$15')
        ->and($html)->toContain('$20')
        ->and($html)->toContain('$25')
        ->and(strpos($html, 'Basic'))->toBeLessThan(strpos($html, 'Medium'))
        ->and(strpos($html, 'Medium'))->toBeLessThan(strpos($html, 'Advanced'))
        ->and($html)->toContain('bg-[color:var(--ce-accent)]');
});

it('renders a matrix with one row per category', function () {
    $this->seed(PricingSeeder::class);

    $video = Division::video();
    $home = Page::query()
        ->where('division_id', $video->id)
        ->where('is_home', true)
        ->first();

    if ($home === null) {
        $home = Page::factory()->forDivision($video)->home()->create([
            'slug' => 'video-home-matrix',
            'blocks' => [],
        ]);

        $planIds = PricingPlan::query()
            ->where('division_id', $video->id)
            ->where('display_style', PricingDisplayStyle::Tiers)
            ->pluck('id')
            ->all();

        $home->update([
            'blocks' => [[
                'type' => 'pricing_cards',
                'data' => [
                    'section_title' => 'How we quote',
                    'source' => 'picked',
                    'layout' => 'matrix',
                    'pricing_plan_ids' => $planIds,
                    'bulk_discount_note' => '20% Off on Bulk Video Editing Services',
                    'view_all_url' => '/video-pricing',
                ],
            ]],
        ]);
    }

    $html = $this->get('/video')->assertOk()->getContent();

    expect($html)->toContain('How we quote')
        ->and($html)->toContain('Video Editing')
        ->and($html)->toContain('Audio Editing')
        ->and($html)->toContain('Story Boarding')
        ->and($html)->toContain('2D Animation')
        ->and($html)->toContain('3D Animation')
        ->and($html)->toContain('ce-price-matrix')
        ->and(substr_count($html, '<tr'))->toBeGreaterThanOrEqual(6);
});

it('hides pricing blocks on IT division pages', function () {
    $it = Division::it();

    $page = Page::factory()->forDivision($it)->published()->create([
        'title' => 'IT Home Pricing Hidden',
        'slug' => 'it-pricing-hidden',
        'template' => PageTemplate::Home,
        'is_home' => false,
        'blocks' => [[
            'type' => 'pricing_cards',
            'data' => [
                'section_title' => 'Should not render pricing',
                'source' => 'picked',
                'layout' => 'cards',
                'pricing_plan_ids' => [],
            ],
        ]],
    ]);

    $html = $this->get('/'.$page->slug.'/')->assertOk()->getContent();

    expect($html)->not->toContain('Should not render pricing')
        ->and($html)->not->toContain('data-type="pricing_cards"');
});

it('seeds video tiers with medium featured and audio matrix values to confirm', function () {
    $this->seed(PricingSeeder::class);

    $audio = PricingPlan::query()
        ->where('title_override', 'Audio Editing')
        ->where('display_style', PricingDisplayStyle::Tiers)
        ->with('tiers')
        ->first();

    expect($audio)->not->toBeNull()
        ->and($audio->tiers)->toHaveCount(3)
        ->and($audio->tiers->firstWhere('name', 'Basic')?->price)->toBe('10')
        ->and($audio->tiers->firstWhere('name', 'Medium')?->is_featured)->toBeTrue()
        ->and($audio->factors_note)->toBe('Pricing varies based on the following factors:');
});
