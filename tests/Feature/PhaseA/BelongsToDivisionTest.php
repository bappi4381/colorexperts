<?php

use App\Models\Division;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('filters records with forDivision and forDivisionOrShared scopes', function () {
    $this->seed(DivisionSeeder::class);

    $image = Division::image();
    $video = Division::video();

    $imagePage = Page::factory()->forDivision($image)->create(['title' => 'Image Page', 'slug' => 'image-page']);
    $videoPage = Page::factory()->forDivision($video)->create(['title' => 'Video Page', 'slug' => 'video-page']);
    $sharedPage = Page::factory()->create([
        'division_id' => null,
        'title' => 'Shared Page',
        'slug' => 'shared-page',
    ]);

    expect(Page::query()->forDivision($image)->pluck('id')->all())
        ->toBe([$imagePage->id])
        ->and(Page::query()->forDivision($video)->pluck('id')->all())
        ->toBe([$videoPage->id])
        ->and(Page::query()->forDivisionOrShared($image)->orderBy('id')->pluck('id')->all())
        ->toBe([$imagePage->id, $sharedPage->id])
        ->and(Page::query()->forDivisionOrShared($video)->orderBy('id')->pluck('id')->all())
        ->toBe([$videoPage->id, $sharedPage->id]);
});
