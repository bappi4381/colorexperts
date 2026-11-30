<?php

use App\Blocks\BlockRegistry;

it('registers new d1 block types and section settings defaults on every block', function () {
    $registry = app(BlockRegistry::class);

    expect($registry->all())->toHaveKeys([
        'feature_showcase',
        'pricing_cards',
        'latest_posts',
    ]);

    $sectionKeys = ['background', 'custom_background_color', 'spacing', 'hidden'];

    foreach ($registry->all() as $type => $block) {
        $defaults = $block->defaultData();

        foreach ($sectionKeys as $key) {
            expect($defaults)->toHaveKey($key);
        }

        expect($defaults)->toHaveKey('background')
            ->and($defaults['spacing'])->toBe('normal')
            ->and($defaults['hidden'])->toBeFalse()
            ->and($defaults['custom_background_color'])->toBeNull()
            ->and(in_array($defaults['background'], ['white', 'light_gray', 'brand_dark', 'custom'], true))->toBeTrue();
    }
});

it('flags hidden sections via Block::isHidden', function () {
    $block = app(BlockRegistry::class)->get('hero');

    expect($block->isHidden(['hidden' => true]))->toBeTrue()
        ->and($block->isHidden(['hidden' => false]))->toBeFalse()
        ->and($block->isHidden([]))->toBeFalse();
});
