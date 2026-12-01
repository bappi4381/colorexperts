<?php

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('hides soft-deleted pages from menus and returns 404 on the front', function () {
    $division = Division::image();
    $menu = Menu::query()
        ->where('division_id', $division->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    $page = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Soon Deleted',
        'slug' => 'soon-deleted',
    ]);

    MenuItem::factory()->for($menu)->page($page)->create(['sort_order' => 0]);

    $menus = app(MenuService::class);
    expect(collect($menus->tree($division, 'main'))->pluck('title'))->toContain('Soon Deleted');

    $this->get('/soon-deleted/')->assertSuccessful();

    $page->delete();
    $menus->forgetAll();

    $titles = collect($menus->tree($division, 'main'))->pluck('title')->all();

    expect($titles)->not->toContain('Soon Deleted');

    $this->get('/soon-deleted/')->assertNotFound();
});
