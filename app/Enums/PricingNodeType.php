<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PricingNodeType: string implements HasLabel
{
    case Group = 'group';
    case Plan = 'plan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Group => 'Group',
            self::Plan => 'Plan',
        };
    }
}
