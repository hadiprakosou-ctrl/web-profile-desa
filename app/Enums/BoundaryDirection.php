<?php

namespace App\Enums;

enum BoundaryDirection: string
{
    case North = 'north';
    case South = 'south';
    case East = 'east';
    case West = 'west';

    public function label(): string
    {
        return match ($this) {
            self::North => 'Sebelah Utara',
            self::South => 'Sebelah Selatan',
            self::East => 'Sebelah Timur',
            self::West => 'Sebelah Barat',
        };
    }
}
