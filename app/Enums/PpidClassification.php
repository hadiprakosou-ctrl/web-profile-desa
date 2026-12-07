<?php

namespace App\Enums;

enum PpidClassification: string
{
    case Periodic = 'periodic';
    case Immediate = 'immediate';
    case Everytime = 'everytime';

    public function label(): string
    {
        return match ($this) {
            self::Periodic => 'Informasi Berkala',
            self::Immediate => 'Informasi Serta-Merta',
            self::Everytime => 'Tersedia Setiap Saat',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Periodic => 'info',
            self::Immediate => 'warning',
            self::Everytime => 'success',
        };
    }
}
