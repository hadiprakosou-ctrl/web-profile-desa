<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use App\Models\PotentialCategory;
use Illuminate\Database\Seeder;

class PotentialAndBusinessCategorySeeder extends Seeder
{
    public function run(): void
    {
        $potentialCategories = [
            [
                'name' => 'Wisata & Kebudayaan',
                'slug' => 'wisata-kebudayaan',
                'description' => 'Destinasi wisata desa, ruang terbuka hijau, dan pelestarian tradisi lokal.',
            ],
            [
                'name' => 'Pertanian & Perkebunan',
                'slug' => 'pertanian-perkebunan',
                'description' => 'Lahan pertanian pangan, kelompok tani, dan komoditas hortikultura desa.',
            ],
            [
                'name' => 'Peternakan & Perikanan',
                'slug' => 'peternakan-perikanan',
                'description' => 'Potensi budidaya ternak, perikanan air tawar, dan ketahanan pangan.',
            ],
            [
                'name' => 'Kerajinan & Industri Lokal',
                'slug' => 'kerajinan-industri-lokal',
                'description' => 'Sentra kerajinan tangan dan usaha produktif masyarakat desa.',
            ],
        ];

        foreach ($potentialCategories as $cat) {
            PotentialCategory::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }

        $businessCategories = [
            ['name' => 'Kuliner & Makanan Olahan', 'slug' => 'kuliner-makanan-olahan'],
            ['name' => 'Kerajinan & Konveksi', 'slug' => 'kerajinan-konveksi'],
            ['name' => 'Pertanian & Pangan', 'slug' => 'pertanian-pangan'],
            ['name' => 'Jasa & Perdagangan', 'slug' => 'jasa-perdagangan'],
            ['name' => 'Peternakan & Perikanan', 'slug' => 'peternakan-perikanan'],
        ];

        foreach ($businessCategories as $cat) {
            BusinessCategory::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
