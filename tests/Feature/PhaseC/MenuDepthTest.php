<?php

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

it('limits menu nesting to three levels', function () {
    $division = Division::image();
    $menu = Menu::query()
        ->where('division_id', $division->id)
        ->where('location', MenuLocation::Main)
        ->firstOrFail();

    $level1 = MenuItem::factory()->for($menu)->label('Level 1')->create(['sort_order' => 0]);
    $level2 = MenuItem::factory()->for($menu)->label('Level 2')->create([
        'parent_id' => $level1->id,
        'sort_order' => 0,
    ]);
    $level3 = MenuItem::factory()->for($menu)->label('Level 3')->create([
        'parent_id' => $level2->id,
        'sort_order' => 0,
    ]);

    expect($level1->level())->toBe(1)
        ->and($level2->level())->toBe(2)
        ->and($level3->level())->toBe(3)
        ->and(MenuItem::MAX_DEPTH)->toBe(3);
});
