<?php

use App\Enums\PageTemplate;
use App\Models\Page;
use App\Models\PricingItem;
use App\Models\PricingPlan;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        DivisionSeeder::class,
        SettingsSeeder::class,
        PageSeeder::class,
        MenuSeeder::class,
    ]);
});

it('seeds the three new image services with plans and keeps Complex Paths at 6.90', function () {
    $this->seed(PricingSeeder::class);

    foreach ([
        'photoshop-masking-services' => ['title' => 'Image Masking', 'from' => '1.49'],
        'photo-retouching-service' => ['title' => 'Photo Retouching', 'from' => '1.49'],
        'photoshop-color-correction' => ['title' => 'Color Correction', 'from' => '0.99'],
    ] as $slug => $expected) {
        $page = Page::query()->where('slug', $slug)->first();

        expect($page)->not->toBeNull()
            ->and($page->template)->toBe(PageTemplate::ImageService)
            ->and($page->pricingPlan)->not->toBeNull()
            ->and($page->pricingPlan->startsFrom())->toBe($expected['from']);

        $this->get('/'.$slug.'/')
            ->assertOk()
            ->assertSee($expected['title'], false);
    }

    $clipping = Page::query()->where('slug', 'clipping-path-service')->firstOrFail();
    $complex = PricingItem::query()
        ->where('pricing_plan_id', $clipping->pricingPlan->id)
        ->where('label', 'Complex Paths')
        ->first();

    expect($complex)->not->toBeNull()
        ->and((string) $complex->price)->toBe('6.90');
});

it('is idempotent when PricingSeeder runs twice', function () {
    $this->seed(PricingSeeder::class);
    $this->seed(PricingSeeder::class);

    foreach ([
        'clipping-path-service',
        'photoshop-masking-services',
        'photo-retouching-service',
        'ghost-mannequin-effects-photoshop',
        'photoshop-shadow-creation',
        'photoshop-color-correction',
    ] as $slug) {
        expect(Page::query()->where('slug', $slug)->count())->toBe(1);
        expect(PricingPlan::query()->where('page_id', Page::query()->where('slug', $slug)->value('id'))->count())->toBe(1);
    }
});

it('lists the new live service urls in the sitemap with trailing slashes', function () {
    $this->seed(PricingSeeder::class);

    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->toContain('/photoshop-masking-services/')
        ->and($xml)->toContain('/photo-retouching-service/')
        ->and($xml)->toContain('/photoshop-color-correction/');
});

it('wires homepage services_grid cards to pages without hash links', function () {
    $this->seed(PricingSeeder::class);

    $home = Page::query()->where('is_home', true)->whereHas('division', fn ($q) => $q->whereNull('url_prefix'))->firstOrFail();
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('From $0.49 per image')
        ->and($html)->toContain('From $1.49 per image')
        ->and($html)->toContain('From $0.99 per image')
        ->and($html)->toContain('/photoshop-masking-services/')
        ->and($html)->toContain('/photo-retouching-service/')
        ->and($html)->toContain('/photoshop-color-correction/');

    $grid = collect($home->fresh()->blocks)->firstWhere('type', 'services_grid');
    expect($grid)->not->toBeNull()
        ->and(count($grid['data']['cards'] ?? []))->toBe(6);

    foreach ($grid['data']['cards'] as $card) {
        expect($card['mode'] ?? null)->toBe('page')
            ->and($card['page_id'] ?? null)->not->toBeNull()
            ->and($card['link'] ?? null)->toBeNull()
            ->and($card['price_from'] ?? null)->toBeNull();
    }
});
