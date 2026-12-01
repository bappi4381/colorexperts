<?php

use App\Models\Division;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DatabaseSeeder::class, SettingsSeeder::class]);
});

it('renders each division primary nav without a division switcher', function (string $path, string $expectedItem) {
    $this->get($path)
        ->assertOk()
        ->assertSee($expectedItem, false)
        ->assertSee('Home', false)
        ->assertDontSee('ce-division-switch', false)
        ->assertDontSee('aria-label="Divisions"', false);
})->with([
    'image home' => ['/', 'Image Editing'],
    'video home' => ['/video', 'Video Editing'],
    'it home' => ['/it', 'Services'],
]);

it('renders the utility bar and division-specific header affordances', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('+1 757 540-5884', false)
        ->assertSee('info@colorexpertsbd.com', false)
        ->assertSee('Upload Files', false)
        ->assertSee('Payment', false)
        ->assertSee('Get a quote', false)
        ->assertSee('Image Editing', false);

    $this->get('/it')
        ->assertOk()
        ->assertSee('Contact Us', false)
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
        ->and($it->primaryCtaLabel())->toBe('Contact Us')
        ->and($it->primaryCtaUrl())->toBe('/it/contact')
        ->and($image->accent_color)->toBe('#2563EB')
        ->and($video->accent_color)->toBe('#6D28D9')
        ->and($it->accent_color)->toBe('#0F766E');
});
