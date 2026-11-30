<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum PageTemplate: string implements HasDescription, HasLabel
{
    case Home = 'home';
    case Service = 'service';
    case Pricing = 'pricing';
    case Standard = 'standard';
    case Contact = 'contact';

    public function getLabel(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::Service => 'Service',
            self::Pricing => 'Pricing',
            self::Standard => 'Standard',
            self::Contact => 'Contact',
        };
    }

    public function getDescription(): ?string
    {
        return match ($this) {
            self::Home => 'Landing page for a division.',
            self::Service => 'Describes a service offering.',
            self::Pricing => 'Pricing Plan layout: division Pricing Builder tree of plan cards.',
            self::Standard => 'General content page.',
            self::Contact => 'Contact details and form section.',
        };
    }
}
