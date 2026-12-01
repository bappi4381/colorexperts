<?php

use App\Models\Division;
use App\Models\Page;
use Database\Seeders\DivisionSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([DivisionSeeder::class, MenuSeeder::class, PageSeeder::class]);
});

it('renders published page blocks on the catch-all slug route', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Clipping Path',
        'slug' => 'clipping-path-demo',
        'blocks' => [
            [
                'type' => 'hero',
                'data' => [
                    'heading' => 'Clipping Path Hero',
                    'subheading' => 'Demo subheading',
                    'buttons' => [],
                ],
            ],
            [
                'type' => 'rich_text',
                'data' => [
                    'content' => '<p>Rich text body for clipping path.</p>',
                ],
            ],
        ],
    ]);

    $this->get('/clipping-path-demo/')
        ->assertSuccessful()
        ->assertSee('Clipping Path')
        ->assertSee('Clipping Path Hero')
        ->assertSee('Rich text body for clipping path.', false);
});

it('returns 404 for draft pages on the catch-all route', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->create([
        'title' => 'Draft Only',
        'slug' => 'draft-only-page',
    ]);

    $this->get('/draft-only-page/')->assertNotFound();
});
