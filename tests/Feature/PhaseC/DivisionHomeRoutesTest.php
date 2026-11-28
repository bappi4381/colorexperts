<?php

use App\Models\Division;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('serves division home routes for image video and it', function () {
    $imageHome = Page::query()->where('division_id', Division::image()->id)->where('is_home', true)->firstOrFail();
    $videoHome = Page::query()->where('division_id', Division::video()->id)->where('is_home', true)->firstOrFail();
    $itHome = Page::query()->where('division_id', Division::it()->id)->where('is_home', true)->firstOrFail();

    $this->get('/')
        ->assertSuccessful()
        ->assertSee($imageHome->title);

    $this->get('/video')
        ->assertSuccessful()
        ->assertSee($videoHome->title);

    $this->get('/it')
        ->assertSuccessful()
        ->assertSee($itHome->title);
});
