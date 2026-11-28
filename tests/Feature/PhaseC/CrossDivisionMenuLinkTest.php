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

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class]);
});

it('allows cross-division page links in menus', function () {
    $image = Division::image();
    $video = Division::video();

    $videoPage = Page::factory()->forDivision($video)->published()->create([
        'title' => 'Video Editing',
        'slug' => 'video-editing-cross',
    ]);

    $menu = Menu::query()
        ->where('division_id', $image->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    MenuItem::factory()->for($menu)->page($videoPage)->create(['sort_order' => 0]);

    $tree = app(MenuService::class)->tree($image, MenuLocation::Main);

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['page_id'])->toBe($videoPage->id)
        ->and($tree[0]['title'])->toBe('Video Editing')
        ->and($tree[0]['url'])->toBe('/video-editing-cross');
});
