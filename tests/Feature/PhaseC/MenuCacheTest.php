<?php

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class]);
});

it('busts menu cache when a linked page title changes', function () {
    Cache::flush();

    $division = Division::image();
    $menu = Menu::query()
        ->where('division_id', $division->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    $page = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Original Title',
        'slug' => 'cache-bust-page',
    ]);

    MenuItem::factory()->for($menu)->page($page)->create([
        'title' => null,
        'sort_order' => 0,
    ]);

    $menus = app(MenuService::class);
    $cacheKey = $menus->cacheKey($division, 'main');

    $first = $menus->tree($division, 'main');
    expect(Cache::has($cacheKey))->toBeTrue()
        ->and($first[0]['title'])->toBe('Original Title');

    $page->update(['title' => 'Renamed Title']);

    expect(Cache::has($cacheKey))->toBeFalse();

    $second = $menus->tree($division, 'main');

    expect($second[0]['title'])->toBe('Renamed Title');
});
