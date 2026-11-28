<?php

use App\Models\Division;
use App\Models\PricingCategory;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('includes cross-listed pricing categories in forDivisionDisplay', function () {
    $image = Division::image();
    $video = Division::video();

    $category = PricingCategory::factory()->forDivision($image)->create([
        'title' => 'Shared Clipping Path',
    ]);

    $category->alsoShowOnDivisions()->sync([$video->id]);

    $forVideo = PricingCategory::query()->forDivisionDisplay($video)->pluck('id');
    $forImage = PricingCategory::query()->forDivisionDisplay($image)->pluck('id');

    expect($forVideo)->toContain($category->id)
        ->and($forImage)->toContain($category->id);

    $other = PricingCategory::factory()->forDivision($image)->create([
        'title' => 'Image Only Category',
    ]);

    expect(PricingCategory::query()->forDivisionDisplay($video)->pluck('id'))
        ->not->toContain($other->id)
        ->and(PricingCategory::query()->forDivisionDisplay($image)->pluck('id'))
        ->toContain($other->id);
});
