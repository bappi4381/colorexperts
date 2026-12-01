<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Paid = 'paid';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quoted => 'Quoted',
            self::Accepted => 'Accepted',
            self::InProgress => 'In progress',
            self::Delivered => 'Delivered',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Quoted => 'warning',
            self::Accepted => 'info',
            self::InProgress => 'primary',
            self::Delivered => 'gray',
            self::Paid => 'success',
            self::Refunded => 'danger',
            self::Cancelled => 'danger',
        };
    }

    public function isPayable(): bool
    {
        return ! in_array($this, [self::Paid, self::Refunded, self::Cancelled], true);
    }
}
