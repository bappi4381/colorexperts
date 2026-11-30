<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PricingStartsFromMode: string implements HasLabel
{
    case Auto = 'auto';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Auto => 'Auto (lowest item price)',
            self::Manual => 'Manual',
        };
    }
}
