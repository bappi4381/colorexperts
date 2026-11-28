<?php

use App\Enums\MenuLocation;
use App\Enums\PageStatus;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\MenuService;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class]);
});

it('hides unpublished pages from MenuService tree', function () {
    $division = Division::image();
    $menu = Menu::query()
        ->where('division_id', $division->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    $published = Page::factory()->forDivision($division)->published()->create([
        'title' => 'Published Page',
        'slug' => 'published-page',
    ]);
    $draft = Page::factory()->forDivision($division)->create([
        'title' => 'Draft Page',
        'slug' => 'draft-page',
        'status' => PageStatus::Draft,
    ]);

    MenuItem::factory()->for($menu)->page($published)->create(['sort_order' => 0]);
    MenuItem::factory()->for($menu)->page($draft)->create(['sort_order' => 1]);
    MenuItem::factory()->for($menu)->label('Always Visible')->create(['sort_order' => 2]);

    $tree = app(MenuService::class)->tree($division, 'main');
    $titles = collect($tree)->pluck('title')->all();

    expect($titles)->toContain('Published Page')
        ->and($titles)->toContain('Always Visible')
        ->and($titles)->not->toContain('Draft Page');
});
