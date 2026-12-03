<?php

use App\Enums\PageTemplate;
use App\Models\Division;
use App\Models\Page;
use App\Models\Redirect;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, SettingsSeeder::class, MenuSeeder::class]);
});

function assertRedirectPath($response, string $expectedPath, int $status = 301): void
{
    $response->assertStatus($status);
    $location = $response->headers->get('Location');
    expect(parse_url((string) $location, PHP_URL_PATH))->toBe($expectedPath);
}

it('301 redirects old service slugs with and without trailing slash', function (string $from) {
    $image = Division::image();

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-redirect-target',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    Redirect::query()->updateOrCreate(
        ['from_path' => 'clipping-path'],
        [
            'to_path' => '/clipping-path-redirect-target/',
            'status' => 301,
            'is_active' => true,
        ],
    );

    assertRedirectPath($this->get($from), '/clipping-path-redirect-target/');
})->with([
    '/clipping-path',
    '/clipping-path/',
]);

it('ignores inactive redirects', function () {
    $image = Division::image();

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-redirect-target',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    Redirect::query()->updateOrCreate(
        ['from_path' => 'clipping-path'],
        [
            'to_path' => '/clipping-path-redirect-target/',
            'status' => 301,
            'is_active' => false,
        ],
    );

    $this->get('/clipping-path/')
        ->assertNotFound();
});

it('does not create redirect loops for the new slug', function () {
    $image = Division::image();

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-redirect-target',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    Redirect::query()->updateOrCreate(
        ['from_path' => 'clipping-path'],
        [
            'to_path' => '/clipping-path-redirect-target/',
            'status' => 301,
            'is_active' => true,
        ],
    );

    Redirect::query()->updateOrCreate(
        ['from_path' => 'clipping-path-redirect-target'],
        [
            'to_path' => '/clipping-path-redirect-target/',
            'status' => 301,
            'is_active' => true,
        ],
    );

    $this->get('/clipping-path-redirect-target/')
        ->assertOk()
        ->assertSee('Clipping Path', false);

    $loop = Redirect::query()->where('from_path', 'clipping-path-redirect-target')->first();
    expect($loop?->wouldLoop())->toBeTrue();
});

it('serves the new slug without redirecting back to the old slug', function () {
    $image = Division::image();

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-redirect-target',
        'template' => PageTemplate::ImageService,
        'blocks' => [],
    ]);

    Redirect::query()->updateOrCreate(
        ['from_path' => 'clipping-path'],
        [
            'to_path' => '/clipping-path-redirect-target/',
            'status' => 301,
            'is_active' => true,
        ],
    );

    expect(Redirect::query()->where('from_path', 'clipping-path-redirect-target')->exists())->toBeFalse();

    $this->get('/clipping-path-redirect-target/')
        ->assertOk()
        ->assertSee('Clipping Path', false);
});

it('301 redirects non-slash cms paths to the trailing-slash canonical', function () {
    $image = Division::image();

    Page::factory()->forDivision($image)->published()->create([
        'title' => 'About',
        'slug' => 'about-slash-test',
        'template' => PageTemplate::Content,
        'blocks' => [],
    ]);

    assertRedirectPath($this->get('/about-slash-test'), '/about-slash-test/');

    $this->get('/about-slash-test/')
        ->assertOk()
        ->assertSee('About', false);
});

it('leaves homepage video it admin and sitemap reachable without slash redirects', function () {
    foreach ([Division::image(), Division::video(), Division::it()] as $division) {
        Page::factory()->forDivision($division)->published()->create([
            'title' => $division->name.' Home',
            'slug' => ($division->url_prefix ?: 'image').'-home-slash',
            'is_home' => true,
            'template' => PageTemplate::Home,
            'blocks' => [],
        ]);
    }

    $this->get('/')->assertOk();
    $this->get('/video')->assertOk();
    $this->get('/it')->assertOk();
    $this->get('/sitemap.xml')->assertOk();

    $admin = $this->get('/admin');
    $adminPath = parse_url((string) $admin->headers->get('Location'), PHP_URL_PATH);
    expect($adminPath)->not->toBe('/admin/');
    expect(in_array($admin->status(), [200, 301, 302], true))->toBeTrue();
});
