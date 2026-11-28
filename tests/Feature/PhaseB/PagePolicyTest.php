<?php

use App\Models\Division;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class]);
});

it('allows super admins to manage any page', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $page = Page::factory()->forDivision(Division::video())->create();

    expect(Gate::forUser($admin)->allows('viewAny', Page::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $page))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $page))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $page))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('restore', $page))->toBeTrue();
});

it('allows editors only assigned divisions and shared pages', function () {
    $image = Division::image();
    $video = Division::video();

    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $editor->divisions()->attach($image);

    $ownPage = Page::factory()->forDivision($image)->create();
    $otherPage = Page::factory()->forDivision($video)->create();
    $sharedPage = Page::factory()->create(['division_id' => null]);

    expect(Gate::forUser($editor)->allows('viewAny', Page::class))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('view', $ownPage))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('update', $ownPage))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('delete', $ownPage))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('restore', $ownPage))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('view', $sharedPage))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('update', $sharedPage))->toBeTrue()
        ->and(Gate::forUser($editor)->denies('view', $otherPage))->toBeTrue()
        ->and(Gate::forUser($editor)->denies('update', $otherPage))->toBeTrue()
        ->and(Gate::forUser($editor)->denies('delete', $otherPage))->toBeTrue();
});
