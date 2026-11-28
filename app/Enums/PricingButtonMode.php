<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PricingButtonMode: string implements HasLabel
{
    case FreeTrialAndQuote = 'free_trial_and_quote';
    case ContactAndQuote = 'contact_and_quote';

    public function getLabel(): string
    {
        return match ($this) {
            self::FreeTrialAndQuote => 'Free trial + quote',
            self::ContactAndQuote => 'Contact + quote',
        };
    }
}
