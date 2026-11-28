<?php

use App\Filament\Resources\PricingCategoryResource\Pages\ListPricingCategories;
use App\Filament\Resources\TestimonialResource\Pages\ListTestimonials;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the testimonials index for an admin', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    $this->actingAs($admin);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ListTestimonials::class)
        ->assertSuccessful();
});

it('renders the pricing categories index for an admin', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    $this->actingAs($admin);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ListPricingCategories::class)
        ->assertSuccessful();
});
