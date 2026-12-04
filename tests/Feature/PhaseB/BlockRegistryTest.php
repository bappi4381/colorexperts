<?php

use App\Blocks\BlockRegistry;

it('registers all twenty-two block types', function () {
    $registry = app(BlockRegistry::class);

    $expected = [
        'hero',
        'rich_text',
        'image_text',
        'before_after',
        'before_after_grid',
        'gallery',
        'video_embed',
        'feature_list',
        'stats',
        'steps',
        'pricing_table',
        'faq',
        'testimonials',
        'clients_logos',
        'services_grid',
        'cta_banner',
        'html',
        'feature_showcase',
        'pricing_cards',
        'service_price_cards',
        'latest_posts',
        'quote_form',
    ];

    expect($registry->all())->toHaveCount(22)
        ->and(array_keys($registry->all()))->toEqual($expected)
        ->and($registry->filamentBuilderBlocks())->toHaveCount(22);
});
