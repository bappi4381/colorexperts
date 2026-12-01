<?php

use App\Models\Division;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('shows all three division names in the switcher with the correct active division', function (string $path, string $activeName) {
    $names = Division::navigation()->pluck('name')->all();

    expect($names)->toBe(['Image Editing', 'Video Production', 'IT Services']);

    $response = $this->get($path)->assertOk();

    foreach ($names as $name) {
        $response->assertSee($name, false);
    }

    $response->assertSee('aria-label="Divisions"', false);
    $response->assertSee('aria-current="page"', false);

    $html = $response->getContent();

    expect(preg_match(
        '/aria-label="Divisions"[\s\S]*?aria-current="page"[^>]*>\s*'.preg_quote($activeName, '/').'\s*</',
        $html
    ))->toBe(1)
        ->and($html)->toContain('ce-division-switch');
})->with([
    'image home' => ['/', 'Image Editing'],
    'video home' => ['/video', 'Video Production'],
    'it home' => ['/it', 'IT Services'],
]);

it('renders each division primary nav from its own menu builder tree', function (string $path, string $expectedItem) {
    $this->get($path)
        ->assertOk()
        ->assertSee($expectedItem, false)
        ->assertSee('Home', false);
})->with([
    'image home' => ['/', 'Services'],
    'video home' => ['/video', 'Services'],
    'it home' => ['/it', 'Contact'],
]);

it('renders the utility bar header and footer shell', function () {
    $this->seed(SettingsSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('+97150-2036-939', false)
        ->assertSee('info@colorexpertsbd.com', false)
        ->assertSee('Upload Files', false)
        ->assertSee('Payment', false)
        ->assertSee('Get a quote', false)
        ->assertSee('Services', false)
        ->assertSee('Company', false)
        ->assertSee('Privacy Policy', false)
        ->assertDontSee('ce-has-hero', false);

    $this->get('/it')
        ->assertOk()
        ->assertSee('Talk to us', false)
        ->assertDontSee('Upload Files', false)
        ->assertDontSee('>Payment<', false);
});

it('seeds quote payment flags and primary cta helpers per division', function () {
    $image = Division::image();
    $video = Division::video();
    $it = Division::it();

    expect($image->has_quote)->toBeTrue()
        ->and($image->has_payment)->toBeTrue()
        ->and($image->primaryCtaLabel())->toBe('Get a quote')
        ->and($image->primaryCtaUrl())->toBe('/get-a-quote')
        ->and($video->has_quote)->toBeTrue()
        ->and($video->primaryCtaUrl())->toBe('/video/get-a-quote')
        ->and($it->has_quote)->toBeFalse()
        ->and($it->has_payment)->toBeFalse()
        ->and($it->primaryCtaLabel())->toBe('Talk to us')
        ->and($it->primaryCtaUrl())->toBe('/it/contact')
        ->and($image->accent_color)->toBe('#2563EB')
        ->and($video->accent_color)->toBe('#6D28D9')
        ->and($it->accent_color)->toBe('#0F766E')
        ->and($image->navTagline())->toBe('Image editing division')
        ->and($video->navTagline())->toBe('Video production division')
        ->and($it->navTagline())->toBe('IT solutions division');
});
