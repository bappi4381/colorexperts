<?php

use App\Filament\Pages\MenuBuilder;
use App\Filament\Resources\MenuResource\Pages\ManageMenus;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the menus list and menu builder for an admin', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();
    $this->actingAs($admin);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ManageMenus::class)
        ->assertSuccessful();

    Livewire::test(MenuBuilder::class, [
        'division' => Division::image()->id,
        'location' => 'main',
    ])->assertSuccessful();
});
