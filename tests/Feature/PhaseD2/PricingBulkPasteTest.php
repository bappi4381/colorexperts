<?php

use App\Support\PricingBulkPaste;

it('parses tab, dash, and pipe bulk paste lines', function () {
    $raw = implode("\n", [
        "Simple\t0.49",
        'Medium - $1.25',
        'Complex | 2.50',
        'broken line without price',
        '',
    ]);

    expect(PricingBulkPaste::parse($raw))->toBe([
        ['label' => 'Simple', 'price' => '0.49'],
        ['label' => 'Medium', 'price' => '1.25'],
        ['label' => 'Complex', 'price' => '2.50'],
    ]);
});
