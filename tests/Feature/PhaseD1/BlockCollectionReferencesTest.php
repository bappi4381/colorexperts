<?php

use App\Blocks\BlockRegistry;
use App\Models\PricingCategory;
use App\Models\Testimonial;
use Database\Seeders\DivisionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DivisionSeeder::class);
});

it('stores testimonials block references as ids not text copies', function () {
    $testimonial = Testimonial::factory()->create([
        'name' => 'Ada Lovelace',
        'text' => 'Unique quote text that must not be embedded in block JSON.',
        'role' => 'Analyst',
    ]);

    $defaults = app(BlockRegistry::class)->get('testimonials')->defaultData();

    expect($defaults)->toHaveKeys(['source', 'testimonial_ids', 'max_count', 'display_style'])
        ->and($defaults['display_style'])->toBe('carousel')
        ->and($defaults)->not->toHaveKey('items')
        ->and(json_encode($defaults))->not->toContain($testimonial->text)
        ->and(json_encode($defaults))->not->toContain($testimonial->name);

    $blockData = [
        'source' => 'pick',
        'testimonial_ids' => [$testimonial->id],
        'max_count' => 5,
        'section_title' => 'Quotes',
    ];

    $encoded = json_encode($blockData);

    expect($encoded)->toContain((string) $testimonial->id)
        ->and($encoded)->not->toContain($testimonial->text)
        ->and($encoded)->not->toContain('Unique quote text');
});

it('stores pricing_cards category ids only without embedding records', function () {
    $category = PricingCategory::factory()->create([
        'title' => 'Clipping Path Demo',
        'starts_from_price' => '0.49',
    ]);

    $defaults = app(BlockRegistry::class)->get('pricing_cards')->defaultData();

    expect($defaults)->toHaveKeys(['selection_mode', 'pricing_category_ids', 'max_count'])
        ->and(json_encode($defaults))->not->toContain($category->title)
        ->and(json_encode($defaults))->not->toContain('0.49');

    $blockData = [
        'selection_mode' => 'selected',
        'pricing_category_ids' => [$category->id],
        'max_count' => 3,
    ];

    $encoded = json_encode($blockData);

    expect($encoded)->toContain((string) $category->id)
        ->and($encoded)->not->toContain($category->title)
        ->and($encoded)->not->toContain('starts_from_price');
});

it('stores clients_logos and latest_posts as filters not full records', function () {
    $clients = app(BlockRegistry::class)->get('clients_logos')->defaultData();
    $posts = app(BlockRegistry::class)->get('latest_posts')->defaultData();

    expect($clients)->toHaveKeys(['source', 'division_filter', 'max_count'])
        ->and($clients)->not->toHaveKey('images')
        ->and($posts)->toHaveKeys(['count', 'category_id'])
        ->and($posts)->not->toHaveKey('posts');
});
