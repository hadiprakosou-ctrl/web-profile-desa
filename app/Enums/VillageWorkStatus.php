<?php

namespace App\Enums;

enum VillageWorkStatus: string
{
    case Planned = 'planned';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Delayed = 'delayed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Ongoing => 'Sedang Dikerjakan',
            self::Completed => 'Selesai 100%',
            self::Delayed => 'Penyesuaian Jadwal',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Planned => 'neutral',
            self::Ongoing => 'info',
            self::Completed => 'success',
            self::Delayed => 'warning',
        };
    }
}
