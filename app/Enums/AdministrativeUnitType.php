<?php

namespace App\Enums;

enum AdministrativeUnitType: string
{
    case Dusun = 'DUSUN';
    case Rw = 'RW';
    case Rt = 'RT';

    public function label(): string
    {
        return match ($this) {
            self::Dusun => 'Dusun',
            self::Rw => 'RW',
            self::Rt => 'RT',
        };
    }
}
