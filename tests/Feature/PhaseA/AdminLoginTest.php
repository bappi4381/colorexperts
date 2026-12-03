<?php

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects guests away from the admin panel', function () {
    $this->get('/admin')
        ->assertRedirect('/admin/login');
});

it('allows an admin to authenticate to the admin panel', function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class, UserSeeder::class]);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    expect($admin)->not->toBeNull();

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(Login::class)
        ->set('data.email', 'admin@example.com')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $this->assertAuthenticatedAs($admin);

    $this->get('/admin')
        ->assertOk();
});
