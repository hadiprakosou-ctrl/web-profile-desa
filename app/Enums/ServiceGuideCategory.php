<?php

namespace App\Enums;

enum ServiceGuideCategory: string
{
    case PopulationAdmin = 'population_admin';
    case DomicileMove = 'domicile_move';
    case BusinessLicense = 'business_license';
    case SocialWelfare = 'social_welfare';
    case MarriageFamily = 'marriage_family';

    public function label(): string
    {
        return match ($this) {
            self::PopulationAdmin => 'Kependudukan (KTP / KK / Akta)',
            self::DomicileMove => 'Domisili & Pindah Datang',
            self::BusinessLicense => 'Usaha & UMKM (SKU)',
            self::SocialWelfare => 'Keringanan & Sosial (SKTM)',
            self::MarriageFamily => 'Nikah & Keluarga (N1–N4)',
        };
    }
}
