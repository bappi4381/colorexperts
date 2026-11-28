<?php

use App\Enums\MenuItemType;
use App\Enums\MenuLocation;
use App\Models\Division;
use App\Models\Menu;
use App\Models\MenuItem;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class]);
});

it('gives labels a null url and no page id', function () {
    $division = Division::image();
    $menu = Menu::query()
        ->where('division_id', $division->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    $item = MenuItem::factory()->for($menu)->label('Services')->create([
        'page_id' => null,
        'url' => null,
    ]);

    expect($item->type)->toBe(MenuItemType::Label)
        ->and($item->page_id)->toBeNull()
        ->and($item->resolvedUrl())->toBeNull()
        ->and($item->resolvedTitle())->toBe('Services');
});
