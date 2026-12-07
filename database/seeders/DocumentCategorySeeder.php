<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Peraturan Desa (Perdes)',
                'slug' => 'peraturan-desa',
                'description' => 'Produk hukum desa yang telah ditetapkan dan terbuka untuk masyarakat.',
            ],
            [
                'name' => 'Perencanaan Desa (RPJMDes / RKPDes)',
                'slug' => 'perencanaan-desa',
                'description' => 'Dokumen perencanaan pembangunan jangka menengah dan tahunan desa.',
            ],
            [
                'name' => 'Laporan & Rekapitulasi Publik',
                'slug' => 'laporan-publik',
                'description' => 'Laporan kinerja dan rekapitulasi agregat non-sensitif (bebas data individu).',
            ],
            [
                'name' => 'Surat Edaran & Pengumuman Resmi',
                'slug' => 'surat-edaran',
                'description' => 'Surat edaran dan pemberitahuan resmi Pemerintah Desa.',
            ],
            [
                'name' => 'Peta & Profil Resmi Desa',
                'slug' => 'peta-profil-resmi',
                'description' => 'Dokumen profil dan peta resmi wilayah Desa Satria Mekar.',
            ],
        ];

        foreach ($categories as $category) {
            DocumentCategory::query()->updateOrCreate(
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
