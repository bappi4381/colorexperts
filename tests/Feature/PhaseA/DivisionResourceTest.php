<?php

use App\Filament\Resources\DivisionResource;
use App\Filament\Resources\DivisionResource\Pages\ListDivisions;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('does not allow creating or deleting divisions via the resource', function () {
    $this->seed(DatabaseSeeder::class);

    $division = Division::query()->first();

    expect(DivisionResource::canCreate())->toBeFalse()
        ->and(DivisionResource::canDelete($division))->toBeFalse()
        ->and(DivisionResource::canDeleteAny())->toBeFalse();
});

it('allows an admin to render the divisions index', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    $this->actingAs($admin);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ListDivisions::class)
        ->assertSuccessful();
});
