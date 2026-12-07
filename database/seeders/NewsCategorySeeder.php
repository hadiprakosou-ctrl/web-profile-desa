<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;

class NewsCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Pemerintahan Desa',
                'slug' => 'pemerintahan-desa',
                'description' => 'Informasi kebijakan, musyawarah, dan kegiatan tata kelola pemerintahan desa.',
            ],
            [
                'name' => 'Pembangunan Desa',
                'slug' => 'pembangunan-desa',
                'description' => 'Kabar pelaksanaan infrastruktur, sarana prasarana, dan program pembangunan desa.',
            ],
            [
                'name' => 'Kemasyarakatan',
                'slug' => 'kemasyarakatan',
                'description' => 'Kegiatan warga, gotong royong, kepemudaan, dan lembaga kemasyarakatan desa.',
            ],
            [
                'name' => 'Kesehatan & Posyandu',
                'slug' => 'kesehatan-posyandu',
                'description' => 'Informasi layanan kesehatan masyarakat, posyandu, dan gerakan hidup sehat.',
            ],
            [
                'name' => 'Ekonomi & UMKM',
                'slug' => 'ekonomi-umkm',
                'description' => 'Pemberdayaan ekonomi warga, pertanian, BUMDes, dan kegiatan pelaku UMKM desa.',
            ],
            [
                'name' => 'Pendidikan & Budaya',
                'slug' => 'pendidikan-budaya',
                'description' => 'Kegiatan pendidikan, keagamaan, olahraga, dan pelestarian budaya lokal.',
            ],
        ];

        foreach ($categories as $category) {
            NewsCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
