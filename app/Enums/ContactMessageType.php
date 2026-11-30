<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ContactMessageType: string implements HasColor, HasLabel
{
    case Contact = 'contact';
    case FtpRequest = 'ftp_request';

    public function getLabel(): string
    {
        return match ($this) {
            self::Contact => 'Contact',
            self::FtpRequest => 'FTP request',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Contact => 'info',
            self::FtpRequest => 'warning',
        };
    }
}
