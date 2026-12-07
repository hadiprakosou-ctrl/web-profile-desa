<?php

namespace App\Enums;

enum DemographicDimension: string
{
    case AgeGroup = 'age_group';
    case Education = 'education';
    case Occupation = 'occupation';
    case Region = 'region';

    public function label(): string
    {
        return match ($this) {
            self::AgeGroup => 'Kelompok Usia',
            self::Education => 'Tingkat Pendidikan',
            self::Occupation => 'Jenis Pekerjaan',
            self::Region => 'Distribusi Wilayah / Dusun',
        };
    }

    public function chartType(): string
    {
        return match ($this) {
            self::AgeGroup => 'horizontal_bar',
            self::Education => 'bar',
            self::Occupation => 'doughnut',
            self::Region => 'table',
        };
    }
}
