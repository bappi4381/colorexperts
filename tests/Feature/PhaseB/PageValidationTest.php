<?php

use App\Models\Division;
use App\Models\Page;
use App\Support\PageValidation;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class]);
});

it('rejects reserved slugs', function () {
    $validator = Validator::make(
        ['slug' => 'admin'],
        ['slug' => PageValidation::slugRules()],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('slug'))->toContain('reserved');
});

it('rejects duplicate slugs', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->create(['slug' => 'about-us']);

    $validator = Validator::make(
        ['slug' => 'about-us'],
        ['slug' => PageValidation::slugRules()],
    );

    expect($validator->fails())->toBeTrue();
});

it('allows updating a page without changing its slug', function () {
    $page = Page::factory()->create(['slug' => 'about-us']);

    $validator = Validator::make(
        ['slug' => 'about-us'],
        ['slug' => PageValidation::slugRules($page)],
    );

    expect($validator->fails())->toBeFalse();
});

it('requires parent to be in the same division', function () {
    $image = Division::image();
    $video = Division::video();

    $parent = Page::factory()->forDivision($video)->create();

    $validator = Validator::make(
        ['parent_id' => $parent->id],
        ['parent_id' => PageValidation::parentRules(null, $image->id)],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('parent_id'))->toContain('same division');
});

it('rejects circular parent relationships', function () {
    $division = Division::image();

    $grandparent = Page::factory()->forDivision($division)->create();
    $parent = Page::factory()->forDivision($division)->create(['parent_id' => $grandparent->id]);
    $child = Page::factory()->forDivision($division)->create(['parent_id' => $parent->id]);

    $validator = Validator::make(
        ['parent_id' => $child->id],
        ['parent_id' => PageValidation::parentRules($grandparent, $division->id)],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('parent_id'))->toContain('circular');
});

it('rejects a second home page in the same division', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->home()->create();

    $validator = Validator::make(
        ['is_home' => true],
        ['is_home' => PageValidation::isHomeRules(null, $division->id)],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('is_home'))->toContain('Only one home page');
});

it('rejects a second shared home page', function () {
    Page::factory()->home()->create(['division_id' => null]);

    $validator = Validator::make(
        ['is_home' => true],
        ['is_home' => PageValidation::isHomeRules(null, null)],
    );

    expect($validator->fails())->toBeTrue();
});
