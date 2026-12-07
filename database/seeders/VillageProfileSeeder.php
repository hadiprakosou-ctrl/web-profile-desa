<?php

namespace Database\Seeders;

use App\Models\VillageProfile;
use Illuminate\Database\Seeder;

class VillageProfileSeeder extends Seeder
{
    public function run(): void
    {
        if (VillageProfile::query()->exists()) {
            return;
        }

        VillageProfile::query()->create([
            'village_name' => 'Desa Satria Mekar',
            'official_name' => 'Pemerintah Desa Satria Mekar',
            'subdistrict_name' => 'Tambun Utara',
            'regency_name' => 'Kabupaten Bekasi',
            'province_name' => 'Jawa Barat',
        ]);
    }
}
