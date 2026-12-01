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

it('renders a hero block heading on a published page', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Hero Image Page',
        'slug' => 'hero-image-page',
        'blocks' => [
            [
                'type' => 'hero',
                'data' => [
                    'heading' => 'Hero Image Heading',
                    'subheading' => 'Readable over the overlay',
                    'buttons' => [
                        ['label' => 'Get a Quote', 'url' => '/get-a-quote'],
                    ],
                    'stats' => [
                        ['value' => '30+', 'label' => 'years of experience'],
                    ],
                    'background_type' => 'image',
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ],
            ],
        ],
    ]);

    $this->get('/hero-image-page/')
        ->assertOk()
        ->assertSee('Hero Image Heading', false)
        ->assertSee('Image Editing', false)
        ->assertSee('30+', false)
        ->assertSee('years of experience', false)
        ->assertSee('ce-hero-copy', false)
        ->assertDontSee('<video', false);
});

it('renders a video element when the hero background type is video', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Hero Video Page',
        'slug' => 'hero-video-page',
        'blocks' => [
            [
                'type' => 'hero',
                'data' => [
                    'heading' => 'Hero Video Heading',
                    'subheading' => 'Video background hero',
                    'buttons' => [],
                    'stats' => [],
                    'background_type' => 'video',
                    'background_video' => 'pages/blocks/demo-hero.mp4',
                    'poster_image' => 'pages/blocks/demo-hero-poster.jpg',
                    'overlay' => true,
                    'overlay_opacity' => 40,
                ],
            ],
        ],
    ]);

    $this->get('/hero-video-page/')
        ->assertOk()
        ->assertSee('Hero Video Heading', false)
        ->assertSee('<video', false)
        ->assertSee('autoplay', false)
        ->assertSee('playsinline', false)
        ->assertSee('pages/blocks/demo-hero.mp4', false);
});
