<?php

use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('allows an authenticated admin to open a signed preview url', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();
    $page = Page::factory()->create([
        'title' => 'Preview Page',
        'blocks' => [
            [
                'type' => 'rich_text',
                'data' => ['content' => '<p>Hello preview</p>'],
            ],
        ],
    ]);

    $url = URL::temporarySignedRoute('pages.preview', now()->addMinutes(10), ['page' => $page]);

    $this->actingAs($admin)
        ->get($url)
        ->assertSuccessful()
        ->assertSee('Preview Page')
        ->assertSee('Hello preview', false);
});

it('rejects an unsigned preview url', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();
    $page = Page::factory()->create();

    $this->actingAs($admin)
        ->get(route('pages.preview', $page))
        ->assertForbidden();
});
