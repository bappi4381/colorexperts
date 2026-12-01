<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum QuoteStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Paid = 'paid';
    case Refunded = 'refunded';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Quoted => 'Quoted',
            self::Accepted => 'Accepted',
            self::InProgress => 'In progress',
            self::Delivered => 'Delivered',
            self::Paid => 'Paid',
            self::Refunded => 'Refunded',
            self::Rejected => 'Rejected',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::New => 'info',
            self::Quoted => 'warning',
            self::Accepted => 'success',
            self::InProgress => 'primary',
            self::Delivered => 'gray',
            self::Paid => 'success',
            self::Refunded => 'danger',
            self::Rejected => 'danger',
        };
    }
}
