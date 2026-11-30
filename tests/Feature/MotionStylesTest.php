<?php

it('defines design-demo motion rules in the front stylesheet', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->not->toBeFalse()
        ->and($css)->toContain('@keyframes ce-fade-up')
        ->and($css)->toContain('.ce-hero-copy > *')
        ->and($css)->toContain('animation-delay: 0.08s')
        ->and($css)->toContain('animation-timeline: view()')
        ->and($css)->toContain('animation-range: entry 0% entry 30%')
        ->and($css)->toContain('@keyframes ce-sweep-clip')
        ->and($css)->toContain('@keyframes ce-sweep-pos')
        ->and($css)->toContain('.ce-sweep-after')
        ->and($css)->toContain('.ce-sweep-line')
        ->and($css)->toContain('animation-play-state: paused')
        ->and($css)->toContain('transition: color 180ms ease')
        ->and($css)->toContain('prefers-reduced-motion: reduce');
});
