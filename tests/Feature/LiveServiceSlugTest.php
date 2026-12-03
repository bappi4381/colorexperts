<?php

use App\Enums\PageTemplate;
use App\Models\Page;
use App\Models\Redirect;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        DivisionSeeder::class,
        SettingsSeeder::class,
        MenuSeeder::class,
        PricingSeeder::class,
    ]);
});

it('serves live image service paths with trailing slash', function (string $slug) {
    $page = Page::query()->where('slug', $slug)->first();

    expect($page)->not->toBeNull()
        ->and($page->publicUrl())->toBe('/'.$slug.'/');

    $this->get('/'.$slug.'/')
        ->assertOk()
        ->assertSee($page->title, false);
})->with([
    'clipping-path-service',
    'photoshop-shadow-creation',
    'ghost-mannequin-effects-photoshop',
]);

it('redirects legacy slugs to live paths', function (string $old, string $neu) {
    expect(Redirect::query()->where('from_path', $old)->where('is_active', true)->exists())->toBeTrue();

    $withoutSlash = $this->get('/'.$old);
    $withoutSlash->assertStatus(301);
    expect(parse_url((string) $withoutSlash->headers->get('Location'), PHP_URL_PATH))->toBe('/'.$neu.'/');

    $withSlash = $this->get('/'.$old.'/');
    $withSlash->assertStatus(301);
    expect(parse_url((string) $withSlash->headers->get('Location'), PHP_URL_PATH))->toBe('/'.$neu.'/');
})->with([
    ['clipping-path', 'clipping-path-service'],
    ['photoshop-shadow', 'photoshop-shadow-creation'],
    ['ghost-mannequin-effect', 'ghost-mannequin-effects-photoshop'],
]);

it('excludes placeholder service pages from the sitemap and keeps pricing pages', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->not->toContain('/clipping-path-service/')
        ->and($xml)->toContain('/pricing-plan/');
});

it('keeps image services on the image_service-compatible template', function () {
    $page = Page::query()->where('slug', 'clipping-path-service')->firstOrFail();

    expect(in_array($page->template, [PageTemplate::Service, PageTemplate::ImageService, PageTemplate::VideoService, PageTemplate::ItService], true))->toBeTrue();
});
