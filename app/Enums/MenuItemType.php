<?php

namespace App\Enums;

enum MenuItemType: string
{
    case Page = 'page';
    case Link = 'link';
    case Label = 'label';

    /** Navbar v2 top-level mega trigger (dual-read with is_mega). */
    case Mega = 'mega';

    /** Navbar v2 column under a mega item. */
    case Group = 'group';

    public function isStructural(): bool
    {
        return match ($this) {
            self::Label, self::Mega, self::Group => true,
            default => false,
        };
    }

    /**
     * Value the legacy front navbar and Menu Builder expect during dual-read.
     */
    public function legacyValue(): string
    {
        return match ($this) {
            self::Mega, self::Group => self::Label->value,
            default => $this->value,
        };
    }
}
