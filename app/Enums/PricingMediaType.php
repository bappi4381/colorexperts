<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PricingMediaType: string implements HasLabel
{
    case BeforeAfter = 'before_after';
    case Video = 'video';

    public function getLabel(): string
    {
        return match ($this) {
            self::BeforeAfter => 'Before / after',
            self::Video => 'Video',
        };
    }
}
