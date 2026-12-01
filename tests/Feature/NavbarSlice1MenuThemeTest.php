<?php

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\MenuService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('seeds division themes and pricing pages idempotently', function () {
    $this->seed(DatabaseSeeder::class);

    $image = Division::image();
    $video = Division::video();
    $it = Division::it();

    expect($image->navTagline())->toBe('Image editing division')
        ->and($video->navTagline())->toBe('Video production division')
        ->and($it->navTagline())->toBe('IT solutions division')
        ->and($image->primaryCtaLabel())->toBe('Get a quote')
        ->and($video->primaryCtaLabel())->toBe('Get a quote')
        ->and($it->primaryCtaLabel())->toBe('Contact Us')
        ->and($image->pricing_page_id)->not->toBeNull()
        ->and($video->pricing_page_id)->not->toBeNull()
        ->and($it->pricing_page_id)->toBeNull();

    $tint = $image->navTintCssVariables();
    expect($tint)->toHaveKeys(['--nav-tint-bg', '--nav-tint-fg'])
        ->and($tint['--nav-tint-fg'])->toBe($image->accent_color)
        ->and($tint['--nav-tint-bg'])->toContain('color-mix')
        ->and($image->navThemeStyle())->toContain('--nav-tint-fg');

    $beforeMenus = Menu::query()->count();
    $beforeItems = MenuItem::query()->count();
    $beforeDivisions = Division::query()->count();

    $this->seed([DivisionSeeder::class, MenuSeeder::class]);

    expect(Menu::query()->count())->toBe($beforeMenus)
        ->and(MenuItem::query()->count())->toBe($beforeItems)
        ->and(Division::query()->count())->toBe($beforeDivisions);
});

it('renders navbar for all three divisions with resolved menu urls', function () {
    $this->seed(DatabaseSeeder::class);

    foreach (['/' => 'Image Editing', '/video' => 'Video Production', '/it' => 'IT Services'] as $path => $name) {
        $this->get($path)
            ->assertOk()
            ->assertSee($name, false)
            ->assertSee('Home', false)
            ->assertSee('Image Editing', false);
    }

    $image = Division::image();
    $tree = app(MenuService::class)->tree($image, MenuLocation::Main);
    $urls = collect($tree)
        ->flatMap(function (array $node): array {
            $walk = function (array $n) use (&$walk): array {
                $out = [];
                if (filled($n['url'] ?? null)) {
                    $out[] = $n['url'];
                }
                foreach ($n['children'] ?? [] as $child) {
                    $out = array_merge($out, $walk($child));
                }

                return $out;
            };

            return $walk($node);
        })
        ->values();

    expect($urls)->not->toBeEmpty()
        ->and($urls->contains(fn (string $url): bool => str_contains($url, 'clipping-path-service')))->toBeTrue();

    $services = collect($tree)->firstWhere('title', 'Image Editing');
    expect($services['type'])->toBe(MenuItemType::Mega->value);
});

it('defaults navbar config to legacy for rollback safety', function () {
    expect(config('colorexperts.navbar.version'))->toBe('legacy');
});

it('does not expose the dropped is_mega column', function () {
    expect(Schema::hasColumn('menu_items', 'is_mega'))->toBeFalse();
});
