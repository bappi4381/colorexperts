<?php

use App\Models\Division;
use App\Models\User;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows editors to access only assigned divisions', function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class]);

    $image = Division::image();
    $video = Division::video();
    $it = Division::it();

    $editor = User::factory()->create([
        'email' => 'editor@example.com',
    ]);
    $editor->assignRole('Editor');
    $editor->divisions()->attach($image);

    expect($editor->canAccessDivision($image))->toBeTrue()
        ->and($editor->canAccessDivision($video))->toBeFalse()
        ->and($editor->canAccessDivision($it))->toBeFalse()
        ->and($editor->canAccessDivision($image->id))->toBeTrue();
});
