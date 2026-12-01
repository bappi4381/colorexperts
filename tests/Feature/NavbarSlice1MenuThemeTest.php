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
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('maps legacy label mega rows to mega and nested labels to group', function () {
    $division = Division::factory()->create(['slug' => 'map-test', 'url_prefix' => 'map-test']);
    $menu = Menu::factory()->create([
        'division_id' => $division->id,
        'location' => MenuLocation::Main,
    ]);

    $mega = MenuItem::factory()->label('Services')->create([
        'menu_id' => $menu->id,
        'is_mega' => true,
        'sort_order' => 0,
    ]);
    $group = MenuItem::factory()->label('Column')->create([
        'menu_id' => $menu->id,
        'parent_id' => $mega->id,
        'is_mega' => false,
        'sort_order' => 0,
    ]);
    $orphanLabel = MenuItem::factory()->label('Standalone')->create([
        'menu_id' => $menu->id,
        'is_mega' => false,
        'sort_order' => 1,
    ]);
    $page = MenuItem::factory()->page()->create([
        'menu_id' => $menu->id,
        'parent_id' => $group->id,
        'sort_order' => 0,
    ]);

    // Force legacy shapes then run the same SQL mapping as the migration.
    DB::table('menu_items')->whereKey($mega->id)->update(['type' => 'label', 'is_mega' => true]);
    DB::table('menu_items')->whereKey($group->id)->update(['type' => 'label', 'is_mega' => false]);

    DB::table('menu_items')->where('type', 'label')->where('is_mega', true)->update(['type' => 'mega']);
    $megaIds = DB::table('menu_items')->where('type', 'mega')->pluck('id');
    DB::table('menu_items')
        ->where('type', 'label')
        ->where('is_mega', false)
        ->whereIn('parent_id', $megaIds->all())
        ->update(['type' => 'group']);

    expect($mega->fresh()->type)->toBe(MenuItemType::Mega)
        ->and($mega->fresh()->is_mega)->toBeTrue()
        ->and($group->fresh()->type)->toBe(MenuItemType::Group)
        ->and($orphanLabel->fresh()->type)->toBe(MenuItemType::Label)
        ->and($page->fresh()->type)->toBe(MenuItemType::Page);
});

it('dual-reads mega and group as legacy label trees for the front menu service', function () {
    $this->seed(DatabaseSeeder::class);

    $image = Division::image();
    $tree = app(MenuService::class)->tree($image, MenuLocation::Main);

    $services = collect($tree)->firstWhere('title', 'Services');

    expect($services)->not->toBeNull()
        ->and($services['type'])->toBe(MenuItemType::Label->value)
        ->and($services['nav_type'])->toBe(MenuItemType::Mega->value)
        ->and($services['is_mega'])->toBeTrue()
        ->and($services['children'])->not->toBeEmpty();

    $firstGroup = $services['children'][0];

    expect($firstGroup['type'])->toBe(MenuItemType::Label->value)
        ->and($firstGroup['nav_type'])->toBe(MenuItemType::Group->value)
        ->and($firstGroup['children'])->not->toBeEmpty();

    $leaf = $firstGroup['children'][0];
    expect($leaf['url'])->not->toBeEmpty();
});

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
        ->and($it->primaryCtaLabel())->toBe('Talk to us')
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

it('keeps legacy navbar rendering for all three divisions with resolved menu urls', function () {
    $this->seed(DatabaseSeeder::class);

    expect(config('colorexperts.navbar.version'))->toBe('legacy');

    foreach (['/' => 'Image Editing', '/video' => 'Video Production', '/it' => 'IT Services'] as $path => $name) {
        $this->get($path)
            ->assertOk()
            ->assertSee($name, false)
            ->assertSee('Home', false)
            ->assertSee('Services', false);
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
});

it('defaults navbar config to legacy for rollback safety', function () {
    expect(config('colorexperts.navbar.version'))->toBe('legacy');
});
