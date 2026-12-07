<?php

namespace App\Enums;

enum ImportDatasetKey: string
{
    case DemographicSnapshots = 'demographic_snapshots';
    case DemographicBreakdowns = 'demographic_breakdowns';
    case AdministrativeUnits = 'administrative_units';
    case VillageOfficials = 'village_officials';
    case BusinessProfiles = 'business_profiles';
    case BusinessProducts = 'business_products';
    case VillagePotentials = 'village_potentials';

    public function label(): string
    {
        return match ($this) {
            self::DemographicSnapshots => 'Ringkasan Statistik Agregat (Snapshot)',
            self::DemographicBreakdowns => 'Rincian Statistik Agregat per Dimensi',
            self::AdministrativeUnits => 'Wilayah Administratif (Dusun / RW / RT)',
            self::VillageOfficials => 'Profil Perangkat Desa',
            self::BusinessProfiles => 'Direktori UMKM Desa',
            self::BusinessProducts => 'Katalog Produk Lokal UMKM',
            self::VillagePotentials => 'Potensi Desa (Wisata, Pertanian, Budaya)',
        };
    }

    public function targetTable(): string
    {
        return $this->value;
    }

    public function allowsUpdateDuplicate(): bool
    {
        // PRD 7.5: demographic_snapshots dilarang menimpa periode lama secara diam-diam
        return $this !== self::DemographicSnapshots;
    }
}
