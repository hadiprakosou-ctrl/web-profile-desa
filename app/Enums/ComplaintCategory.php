<?php

namespace App\Enums;

enum ComplaintCategory: string
{
    case Infrastructure = 'infrastruktur';
    case Environment = 'lingkungan';
    case PublicService = 'pelayanan_publik';
    case SecurityOrder = 'keamanan_ketertiban';
    case SocialHealth = 'sosial_kesehatan';
    case DevelopmentSuggestion = 'saran_pembangunan';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Infrastructure => 'Infrastruktur & Jalan',
            self::Environment => 'Kebersihan & Lingkungan',
            self::PublicService => 'Pelayanan Administrasi Desa',
            self::SecurityOrder => 'Ketertiban & Keamanan',
            self::SocialHealth => 'Sosial & Kesehatan Masyarakat',
            self::DevelopmentSuggestion => 'Usulan / Saran Pembangunan',
            self::Other => 'Lainnya',
        };
    }
}
