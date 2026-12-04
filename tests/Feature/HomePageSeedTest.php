<?php

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PricingPlan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds three division homes that match the design-demo block order', function () {
    $this->seed(DatabaseSeeder::class);

    $imageHome = Page::query()->where('is_home', true)->whereHas('division', fn ($q) => $q->where('slug', 'image'))->first();
    $videoHome = Page::query()->where('is_home', true)->whereHas('division', fn ($q) => $q->where('slug', 'video'))->first();
    $itHome = Page::query()->where('is_home', true)->whereHas('division', fn ($q) => $q->where('slug', 'it'))->first();

    expect($imageHome)->not->toBeNull()
        ->and(collect($imageHome->blocks)->pluck('type')->all())->toBe([
            'hero',
            'clients_logos',
            'services_grid',
            'before_after_grid',
            'service_price_cards',
            'steps',
            'testimonials',
            'services_grid',
            'cta_banner',
        ])
        ->and(collect($videoHome->blocks)->pluck('type')->all())->toContain('hero', 'cta_banner')
        ->and(collect($itHome->blocks)->pluck('type')->all())->toContain('hero', 'cta_banner')
        ->and(collect($itHome->blocks)->pluck('type')->all())->not->toContain('pricing_cards')
        ->and(collect($itHome->blocks)->pluck('type')->all())->not->toContain('service_price_cards');

    $pricingCards = collect($imageHome->blocks)->firstWhere('type', 'service_price_cards');
    expect($pricingCards['data']['page_ids'] ?? [])->toHaveCount(6)
        ->and(PricingPlan::query()->count())->toBeGreaterThanOrEqual(6);

    $this->get('/')
        ->assertOk()
        ->assertSee('Professional photo editing for e-commerce and photography brands', false)
        ->assertSee('Clipping Path', false)
        ->assertSee('Shoe Photo Editing', false)
        ->assertSee('Basic Paths', false)
        ->assertSee('$0.49', false)
        ->assertSee('Need video or IT work too?', false)
        ->assertSee('[Hero background: image or video, set from admin]', false)
        ->assertSee('[Client logo]', false)
        ->assertDontSee('src=""', false);

    $this->get('/video')
        ->assertOk()
        ->assertSee('[Replace in admin]', false)
        ->assertSee('Get a Quote', false);

    $itResponse = $this->get('/it')->assertOk();
    $itHtml = $itResponse->getContent();

    expect($itHtml)->toContain('Contact Us')
        ->and($itHtml)->not->toContain('Get a Free Trial')
        ->and($itHtml)->not->toContain('Free Trial')
        ->and($itHtml)->not->toContain('Upload Files')
        ->and($itHtml)->not->toContain('>Payment<');
});

it('seeds main and footer menus with Pricing Portfolio About and company links', function () {
    $this->seed(DatabaseSeeder::class);

    $image = Division::image();
    $main = Menu::query()->where('division_id', $image->id)->where('location', MenuLocation::Main)->first();
    $footer = Menu::query()->where('division_id', $image->id)->where('location', MenuLocation::Footer)->first();

    $mainTitles = MenuItem::query()
        ->where('menu_id', $main->id)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->pluck('title')
        ->all();
    $footerTitles = MenuItem::query()
        ->where('menu_id', $footer->id)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->pluck('title')
        ->all();

    expect($mainTitles)->toBe([
        'Home',
        'Image Editing',
        'Video Production',
        'IT Services',
        'Price',
        'Payment',
        'Offers',
        'Upload Files',
    ])
        ->and($footerTitles)->toContain('About', 'Blog', 'Contact');

    $it = Division::it();
    $itMain = Menu::query()->where('division_id', $it->id)->where('location', MenuLocation::Main)->first();
    $itMainTitles = MenuItem::query()
        ->where('menu_id', $itMain->id)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->pluck('title')
        ->all();

    expect($itMainTitles)->toBe(['Home', 'Services', 'Portfolio', 'About Us', 'Contact Us'])
        ->and($itMainTitles)->not->toContain('Price')
        ->and($itMainTitles)->not->toContain('Payment')
        ->and($itMainTitles)->not->toContain('Upload Files');

    $video = Division::video();
    $videoMain = Menu::query()->where('division_id', $video->id)->where('location', MenuLocation::Main)->first();
    $videoMainTitles = MenuItem::query()
        ->where('menu_id', $videoMain->id)
        ->whereNull('parent_id')
        ->orderBy('sort_order')
        ->pluck('title')
        ->all();

    expect($videoMainTitles)->toBe([
        'Home',
        'Video Editing',
        'Post Production',
        'Audio Editing',
        'Price',
        'Payment',
        'Upload Files',
    ]);
});
