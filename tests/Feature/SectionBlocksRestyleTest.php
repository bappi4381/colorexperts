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

it('renders restyled section blocks with design-system wrappers and service card fields', function () {
    $division = Division::image();

    Page::factory()->forDivision($division)->published()->create([
        'title' => 'Section Blocks Demo',
        'slug' => 'section-blocks-demo',
        'blocks' => [
            [
                'type' => 'services_grid',
                'data' => [
                    'eyebrow' => 'Services',
                    'section_title' => 'Editing services',
                    'intro_text' => 'Pick a service to start.',
                    'cards' => [
                        [
                            'mode' => 'manual',
                            'title' => 'Clipping Path',
                            'description' => 'Clean hand-drawn paths.',
                            'price_from' => 'From $0.49 per image',
                            'link' => '/clipping-path-service/',
                        ],
                    ],
                    'background' => 'white',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
            [
                'type' => 'steps',
                'data' => [
                    'eyebrow' => 'How it works',
                    'section_title' => 'Three steps',
                    'items' => [
                        ['title' => 'Get a quote', 'text' => 'Tell us what you need.'],
                    ],
                    'background' => 'white',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
            [
                'type' => 'cta_banner',
                'data' => [
                    'heading' => 'Start with a free trial',
                    'subheading' => 'Send two images first.',
                    'button_label' => 'Get a Free Trial',
                    'button_url' => '/free-trial',
                    'secondary_button_label' => 'Get a Quote',
                    'secondary_button_url' => '/get-a-quote',
                    'background' => 'brand_dark',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
            [
                'type' => 'clients_logos',
                'data' => [
                    'section_title' => 'Trusted by e-commerce brands worldwide',
                    'source' => 'collection',
                    'background' => 'light_gray',
                    'spacing' => 'normal',
                    'hidden' => false,
                ],
            ],
        ],
    ]);

    $this->get('/section-blocks-demo/')
        ->assertOk()
        ->assertSee('ce-section', false)
        ->assertSee('ce-section-alt', false)
        ->assertSee('Services', false)
        ->assertSee('Editing services', false)
        ->assertSee('Clipping Path', false)
        ->assertSee('Clean hand-drawn paths.', false)
        ->assertSee('From $0.49 per image', false)
        ->assertSee('ce-card', false)
        ->assertSee('How it works', false)
        ->assertSee('Get a quote', false)
        ->assertSee('ce-icon-tile-circle', false)
        ->assertSee('Start with a free trial', false)
        ->assertSee('Get a Free Trial', false)
        ->assertSee('Get a Quote', false)
        ->assertSee('ce-btn-on-accent', false)
        ->assertSee('Trusted by e-commerce brands worldwide', false);
});
