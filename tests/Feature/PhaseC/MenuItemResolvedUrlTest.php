<?php

use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class]);
});

it('resolves home page urls from division url prefixes', function () {
    $image = Division::image();
    $video = Division::video();
    $it = Division::it();

    $imageHome = Page::factory()->forDivision($image)->home()->create([
        'title' => 'Image Home',
        'slug' => 'image-home-url',
    ]);
    $videoHome = Page::factory()->forDivision($video)->home()->create([
        'title' => 'Video Home',
        'slug' => 'video-home-url',
    ]);
    $itHome = Page::factory()->forDivision($it)->home()->create([
        'title' => 'IT Home',
        'slug' => 'it-home-url',
    ]);

    $imageMenu = Menu::query()->where('division_id', $image->id)->where('location', MenuLocation::Main)->firstOrFail();
    $videoMenu = Menu::query()->where('division_id', $video->id)->where('location', MenuLocation::Main)->firstOrFail();
    $itMenu = Menu::query()->where('division_id', $it->id)->where('location', MenuLocation::Main)->firstOrFail();

    $imageItem = MenuItem::factory()->for($imageMenu)->page($imageHome)->create();
    $videoItem = MenuItem::factory()->for($videoMenu)->page($videoHome)->create();
    $itItem = MenuItem::factory()->for($itMenu)->page($itHome)->create();

    $imageItem->load('page.division');
    $videoItem->load('page.division');
    $itItem->load('page.division');

    expect($imageItem->resolvedUrl())->toBe('/')
        ->and($videoItem->resolvedUrl())->toBe('/video')
        ->and($itItem->resolvedUrl())->toBe('/it');
});
