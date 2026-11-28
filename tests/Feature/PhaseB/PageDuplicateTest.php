<?php

use App\Enums\PageStatus;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('duplicates a page as a draft copy without media', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();
    $this->actingAs($admin);

    $page = Page::factory()->published()->create([
        'title' => 'Services',
        'slug' => 'services',
        'is_home' => true,
        'blocks' => [
            ['type' => 'cta_banner', 'data' => ['heading' => 'Go', 'button_label' => 'Click', 'button_url' => 'https://example.com']],
        ],
    ]);

    $copy = PageResource::duplicatePage($page);

    expect($copy->id)->not->toBe($page->id)
        ->and($copy->title)->toBe('Services (Copy)')
        ->and($copy->slug)->not->toBe('services')
        ->and($copy->status)->toBe(PageStatus::Draft)
        ->and($copy->is_home)->toBeFalse()
        ->and($copy->published_at)->toBeNull()
        ->and($copy->blocks)->toBe($page->blocks)
        ->and($copy->created_by)->toBe($admin->id);
});
