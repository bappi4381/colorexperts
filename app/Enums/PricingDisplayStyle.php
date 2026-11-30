<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum PricingDisplayStyle: string implements HasDescription, HasLabel
{
    case List = 'list';
    case Tiers = 'tiers';

    public function getLabel(): string
    {
        return match ($this) {
            self::List => 'List',
            self::Tiers => 'Tiers',
        };
    }

    public function getDescription(): ?string
    {
        return match ($this) {
            self::List => 'Item rows with label and price (Image Editing style).',
            self::Tiers => 'Basic / Medium / Advanced tier cards (Video Production style).',
        };
    }
}
