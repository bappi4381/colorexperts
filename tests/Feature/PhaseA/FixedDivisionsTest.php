<?php

use App\Models\Division;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('seeds exactly three fixed divisions', function () {
    $this->seed(DivisionSeeder::class);

    expect(Division::query()->count())->toBe(3)
        ->and(Division::query()->orderBy('sort_order')->pluck('slug')->all())
        ->toBe(['image', 'video', 'it']);
});

it('denies creating or deleting divisions via policy', function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class]);

    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $admin->divisions()->sync(Division::query()->pluck('id'));

    $division = Division::image();

    expect(Gate::forUser($admin)->allows('create', Division::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $division))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $division))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $division))->toBeTrue();
});
