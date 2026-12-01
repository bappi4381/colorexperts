<?php

namespace App\Enums;

enum MenuItemType: string
{
    case Page = 'page';
    case Link = 'link';
    case Label = 'label';
    case Mega = 'mega';
    case Group = 'group';

    public function isStructural(): bool
    {
        return match ($this) {
            self::Label, self::Mega, self::Group => true,
            default => false,
        };
    }
}
