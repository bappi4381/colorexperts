<?php

use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('soft deletes and restores a page', function () {
    $this->seed([RoleSeeder::class, DivisionSeeder::class]);

    $page = Page::factory()->create(['slug' => 'soft-delete-me']);

    $page->delete();

    expect(Page::query()->whereKey($page->id)->exists())->toBeFalse()
        ->and(Page::withTrashed()->whereKey($page->id)->exists())->toBeTrue();

    $page->restore();

    expect(Page::query()->whereKey($page->id)->exists())->toBeTrue()
        ->and($page->fresh()->trashed())->toBeFalse();
});
