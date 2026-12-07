<?php

namespace App\Enums;

enum AnnouncementPriority: string
{
    case Penting = 'penting';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Penting => 'PENTING',
            self::Info => 'INFO',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Penting => 'warning',
            self::Info => 'mist',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Penting => 'alert-circle',
            self::Info => 'info',
        };
    }
}
