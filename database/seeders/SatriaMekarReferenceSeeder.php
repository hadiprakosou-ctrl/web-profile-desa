<?php

namespace Database\Seeders;

use App\Enums\BoundaryDirection;
use App\Enums\ContentStatus;
use App\Models\AdminUser;
use App\Models\DemographicSnapshot;
use App\Models\HistoryMilestone;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\OrganizationalPosition;
use App\Models\VillageBoundary;
use App\Models\VillageGreeting;
use App\Models\VillageHistory;
use App\Models\VillageMission;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use App\Services\HtmlSanitizerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Seeder data contoh/referensi struktur awal (placeholder untuk simulasi & pengujian).
 * Ganti seluruh identitas perangkat desa dan konten publik dengan data resmi yang disahkan sebelum go-live.
 */
class SatriaMekarReferenceSeeder extends Seeder
{
    public function run(): void
    {
        /** @var HtmlSanitizerService $sanitizer */
        $sanitizer = app(HtmlSanitizerService::class);

        $superAdmin = AdminUser::query()->orderBy('id')->first();
        $adminId = $superAdmin?->id;
        $publishedAt = now()->subDays(7);

        // Bersihkan data placeholder awal jika pernah tersimpan sebelumnya
        VillageOfficial::query()->where('name', 'H. Ahmad Fauzi, S.IP.')->delete();
        VillageGreeting::query()->where('speaker_name', 'H. Nama Kepala Desa, S.IP.')->delete();
        VillageVision::query()->where('period_start', 2026)->where('period_end', 2032)->delete();
        VillageVision::query()->where('period_end', '!=', 2034)->update(['is_current' => false]);

        // 1. Profil Resmi Desa Satriamekar (tanpa mengasumsikan telepon/email/WA pribadi yang belum terverifikasi Pemdes)
        $profile = VillageProfile::query()->first();
        $profilePayload = [
            'village_name' => 'Desa Satriamekar',
            'official_name' => 'Pemerintah Desa Satriamekar',
            'subdistrict_name' => 'Tambun Utara',
            'regency_name' => 'Kabupaten Bekasi',
            'province_name' => 'Jawa Barat',
            'address' => 'Jl. Raya Pisangan, Kampung Pisangan, Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat',
            'postal_code' => '17511',
            'area_km2' => 4.50,
            'latitude' => -6.197538,
            'longitude' => 107.043422,
            'updated_by' => $adminId,
        ];

        if ($profile) {
            $profile->update($profilePayload);
        } else {
            VillageProfile::query()->create($profilePayload);
        }

        // 2. Batas Wilayah Administratif (sesuai topologi batas Kemendagri 32.16.05.2003)
        $boundaries = [
            [
                'direction' => BoundaryDirection::North,
                'neighbor_name' => 'Desa Sriamur dan Desa Srimukti',
                'neighbor_subdistrict' => 'Kecamatan Tambun Utara',
                'source_note' => 'Referensi batas administratif Kemendagri wilayah Desa Satriamekar (32.16.05.2003)',
            ],
            [
                'direction' => BoundaryDirection::South,
                'neighbor_name' => 'Desa Satriajaya',
                'neighbor_subdistrict' => 'Kecamatan Tambun Utara',
                'source_note' => 'Referensi batas administratif Kemendagri wilayah Desa Satriamekar (32.16.05.2003)',
            ],
            [
                'direction' => BoundaryDirection::East,
                'neighbor_name' => 'Desa Srijaya dan Desa Jejalenjaya',
                'neighbor_subdistrict' => 'Kecamatan Tambun Utara',
                'source_note' => 'Referensi batas administratif Kemendagri wilayah Desa Satriamekar (32.16.05.2003)',
            ],
            [
                'direction' => BoundaryDirection::West,
                'neighbor_name' => 'Kelurahan Kebalen dan Aliran Kali Bekasi',
                'neighbor_subdistrict' => 'Kecamatan Babelan',
                'source_note' => 'Referensi batas administratif Kemendagri dan aliran Kali Bekasi di perbatasan Kecamatan Babelan',
            ],
        ];

        foreach ($boundaries as $boundary) {
            VillageBoundary::query()->updateOrCreate(
                ['direction' => $boundary['direction']->value],
                [
                    'neighbor_name' => $boundary['neighbor_name'],
                    'neighbor_subdistrict' => $boundary['neighbor_subdistrict'],
                    'source_note' => $boundary['source_note'],
                ]
            );
        }

        // 3. Kerangka Jabatan Pemerintahan Desa (Permendagri No. 84 Tahun 2015)
        $kadesPosition = OrganizationalPosition::query()->updateOrCreate(
            ['position_code' => 'KADES'],
            [
                'parent_position_id' => null,
                'position_name' => 'Kepala Desa',
                'unit_name' => 'Pemerintah Desa Satriamekar',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $sekdesPosition = OrganizationalPosition::query()->updateOrCreate(
            ['position_code' => 'SEKDES'],
            [
                'parent_position_id' => $kadesPosition->id,
                'position_name' => 'Sekretaris Desa',
                'unit_name' => 'Sekretariat Desa',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $subPositions = [
            ['code' => 'KAUR_TU', 'name' => 'Kepala Urusan Tata Usaha dan Umum', 'unit' => 'Sekretariat Desa', 'parent' => $sekdesPosition->id, 'order' => 3],
            ['code' => 'KAUR_KEU', 'name' => 'Kepala Urusan Keuangan', 'unit' => 'Sekretariat Desa', 'parent' => $sekdesPosition->id, 'order' => 4],
            ['code' => 'KAUR_PER', 'name' => 'Kepala Urusan Perencanaan', 'unit' => 'Sekretariat Desa', 'parent' => $sekdesPosition->id, 'order' => 5],
            ['code' => 'KASI_PEM', 'name' => 'Kepala Seksi Pemerintahan', 'unit' => 'Pelaksana Teknis', 'parent' => $kadesPosition->id, 'order' => 6],
            ['code' => 'KASI_KESRA', 'name' => 'Kepala Seksi Kesejahteraan', 'unit' => 'Pelaksana Teknis', 'parent' => $kadesPosition->id, 'order' => 7],
            ['code' => 'KASI_PEL', 'name' => 'Kepala Seksi Pelayanan', 'unit' => 'Pelaksana Teknis', 'parent' => $kadesPosition->id, 'order' => 8],
        ];

        foreach ($subPositions as $pos) {
            OrganizationalPosition::query()->updateOrCreate(
                ['position_code' => $pos['code']],
                [
                    'parent_position_id' => $pos['parent'],
                    'position_name' => $pos['name'],
                    'unit_name' => $pos['unit'],
                    'sort_order' => $pos['order'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Contoh Data Perangkat Desa (Placeholder — ganti dengan data resmi sebelum go-live)
        $kadesOfficial = VillageOfficial::query()->updateOrCreate(
            ['position_id' => $kadesPosition->id, 'name' => 'Kepala Desa Contoh'],
            [
                'bio' => 'Placeholder profil Kepala Desa untuk keperluan simulasi struktur pemerintahan desa pada portal.',
                'term_start' => '2026-01-01',
                'term_end' => '2034-01-01',
                'display_order' => 1,
                'is_active' => true,
                'status' => ContentStatus::Published,
            ]
        );

        // 5. Sambutan Kepala Desa (Placeholder)
        VillageGreeting::query()->updateOrCreate(
            ['speaker_name' => 'Kepala Desa Contoh'],
            [
                'term_label' => 'Periode 2026 s.d. 2034',
                'village_official_id' => $kadesOfficial->id,
                'speaker_title' => 'Kepala Desa Satriamekar',
                'headline' => 'Mewujudkan Tata Kelola Desa Satriamekar yang Transparan, Akuntabel, dan Melayani',
                'excerpt' => 'Situs resmi Pemerintah Desa Satriamekar hadir untuk memperkuat keterbukaan informasi publik, penataan aset desa, serta pelayanan masyarakat yang cepat dan merata.',
                'body' => $sanitizer->clean(
                    '<p>Assalamu\'alaikum warahmatullahi wabarakatuh. Selamat datang di situs resmi Pemerintah Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi.</p>'
                    .'<p>Kehadiran situs ini bertujuan memudahkan seluruh warga, mulai dari Kampung Pisangan hingga kawasan permukiman di wilayah Desa Satriamekar, untuk mengakses informasi pemerintahan, layanan desa, dan perkembangan pembangunan secara terbuka.</p>'
                    .'<p>Pada masa bakti periode 2026 s.d. 2034, kami menaruh perhatian penuh pada keterbukaan informasi anggaran desa, penataan serta pengamanan aset milik desa, dan peningkatan mutu pelayanan dasar kesehatan, pendidikan, serta ketertiban lingkungan.</p>'
                    .'<p>Mari bersama-sama menjaga kerukunan dan membangun Desa Satriamekar yang tertib, aman, dan sejahtera.</p>'
                ),
                'status' => ContentStatus::Published,
                'published_at' => $publishedAt,
                'created_by' => $adminId,
                'reviewed_by' => $adminId,
                'reviewed_at' => $publishedAt,
            ]
        );

        // 6. Sejarah Wilayah & Lini Masa
        $history = VillageHistory::query()->updateOrCreate(
            ['title' => 'Sejarah dan Perkembangan Wilayah Desa Satriamekar'],
            [
                'content' => $sanitizer->clean(
                    '<p><strong>Desa Satriamekar</strong> merupakan salah satu desa di Kecamatan Tambun Utara, Kabupaten Bekasi, Provinsi Jawa Barat, dengan kode wilayah administratif Kemendagri <strong>32.16.05.2003</strong> dan luas wilayah sekitar <strong>4,50 km²</strong>.</p>'
                    .'<p>Secara geografis, wilayah Desa Satriamekar terletak di bagian barat Kecamatan Tambun Utara dan berbatasan langsung dengan aliran Sungai Kali Bekasi di sisi barat yang memisahkannya dengan wilayah Kecamatan Babelan. Pusat aktivitas pemerintahan dan sosial masyarakat berkembang di kawasan <strong>Kampung Pisangan</strong> di sepanjang koridor Jl. Raya Pisangan, tempat Kantor Desa Satriamekar dan fasilitas pendidikan dasar seperti SDN Satria Mekar 01 dan SDN Satria Mekar 02 berada.</p>'
                    .'<p>Seiring pertumbuhan wilayah penyangga perkotaan di Kabupaten Bekasi, Desa Satriamekar mengalami perkembangan dari kawasan pedesaan agraris menjadi wilayah hunian yang dinamis dengan perpaduan permukiman warga kampung lama seperti Kampung Pisangan serta kawasan perumahan modern seperti Darmawangsa Residence.</p>'
                ),
                'source_note' => 'Referensi Kemendagri (Kode Wilayah 32.16.05.2003), BPS Kabupaten Bekasi, Kemendikdasmen, dan rujukan publik wilayah Desa Satriamekar.',
                'status' => ContentStatus::Published,
                'updated_by' => $adminId,
                'reviewed_by' => $adminId,
                'reviewed_at' => $publishedAt,
            ]
        );

        $milestones = [
            [
                'year_label' => 'Kode 32.16.05.2003',
                'event_title' => 'Penetapan Administratif Desa Satriamekar',
                'description' => 'Desa Satriamekar tercatat resmi sebagai bagian dari Kecamatan Tambun Utara, Kabupaten Bekasi, dengan luas wilayah sekitar 4,50 km² yang berpusat di koridor Kampung Pisangan.',
                'sort_order' => 1,
            ],
            [
                'year_label' => 'Perkembangan Kawasan',
                'event_title' => 'Pertumbuhan Permukiman & Pendidikan Dasar',
                'description' => 'Wilayah desa berkembang dari kawasan agraris menjadi kawasan permukiman penyangga Tambun Utara dengan fasilitas pendidikan publik seperti SDN Satria Mekar 01 dan 02 serta kawasan hunian seperti Kampung Pisangan dan Darmawangsa Residence.',
                'sort_order' => 2,
            ],
            [
                'year_label' => 'Periode 2026 s.d. 2034',
                'event_title' => 'Penguatan Keterbukaan Informasi & Tata Kelola Desa',
                'description' => 'Pelantikan kepemimpinan desa periode 2026 s.d. 2034 dengan fokus utama pada transparansi anggaran, penataan dan inventarisasi aset desa, serta pembaruan layanan informasi publik.',
                'sort_order' => 3,
            ],
        ];

        foreach ($milestones as $milestone) {
            HistoryMilestone::query()->updateOrCreate(
                [
                    'village_history_id' => $history->id,
                    'sort_order' => $milestone['sort_order'],
                ],
                [
                    'year_label' => $milestone['year_label'],
                    'event_title' => $milestone['event_title'],
                    'description' => $milestone['description'],
                    'status' => ContentStatus::Published,
                ]
            );
        }

        // 7. Visi & Misi Desa (Periode 2026 s.d. 2034)
        $vision = VillageVision::query()->updateOrCreate(
            ['period_start' => 2026, 'period_end' => 2034],
            [
                'vision_text' => 'Bersama Membangun Desa Maju dalam Pembangunan, kuat dalam kebersamaan, Sejahtera dalam kehidupan, Menuju Desa Satriamekar Berdaya',
                'source_note' => 'Dokumen Visi & Misi Pemerintah Desa Satriamekar.',
                'is_current' => true,
                'status' => ContentStatus::Published,
                'created_by' => $adminId,
                'reviewed_by' => $adminId,
                'reviewed_at' => $publishedAt,
            ]
        );

        $missions = [
            'Mendorong Pembangunan Infrastruktur desa secara merata dan berkelanjutan',
            'Meningkatkan Pelayanan Pemerintahan desa yang profesional, Jujur, Transfaran dan Akuntabel',
            'Mengembangkan kualitas Pendidikan dan kesehatan untuk Kesejahteraan Warga',
            'Meningkatkan rasa persatuan dan gotong royong dalam kehidupan bermasyarakat',
            'Mengoptimalkan pemanfaatan teknologi informasi untuk mendukung tata kelola pemerintahan desa',
            'Meningkatkan kapasitas dan peran aktif masyarakat dalam pembangunan desa',
            'Meningkatkan minat bakat pemuda untuk menjadikan pemuda yang berdaya',
        ];

        foreach ($missions as $index => $missionText) {
            VillageMission::query()->updateOrCreate(
                [
                    'vision_id' => $vision->id,
                    'sort_order' => $index + 1,
                ],
                [
                    'mission_text' => $missionText,
                    'status' => ContentStatus::Published,
                ]
            );
        }

        VillageMission::query()
            ->where('vision_id', $vision->id)
            ->where('sort_order', '>', count($missions))
            ->delete();

        // 8. Ringkasan Data Agregat Demografis Terpublikasi (hanya angka agregat terverifikasi, tanpa rekayasa rincian)
        DemographicSnapshot::query()->updateOrCreate(
            [
                'period_year' => 2024,
                'period_key' => 'publikasi_bps',
            ],
            [
                'period_date' => '2024-12-31',
                'population_total' => 68561,
                'male_total' => null,
                'female_total' => null,
                'household_total' => null,
                'source_note' => 'Publikasi BPS Kabupaten Bekasi / Kecamatan Tambun Utara Dalam Angka (rujukan publik Wikipedia Desa Satriamekar)',
                'indicator_notes' => 'Angka total penduduk merupakan rujukan agregat publik wilayah Desa Satriamekar (luas 4,50 km²). Rincian jenis kelamin, jumlah Kepala Keluarga (KK), dan distribusi per dusun/RW/RT menunggu pemutakhiran data resmi Pemerintah Desa.',
                'status' => ContentStatus::Published,
                'created_by' => $adminId,
                'reviewed_by' => $adminId,
                'reviewed_at' => $publishedAt,
                'published_at' => $publishedAt,
            ]
        );

        // 9. Berita Informasi Publik Terverifikasi (jika kategori Pemerintahan Desa tersedia)
        $govCategory = NewsCategory::query()->where('slug', 'pemerintahan-desa')->first();
        if ($govCategory && $adminId) {
            NewsPost::query()->updateOrCreate(
                ['slug' => 'pelantikan-kepala-desa-satriamekar-periode-2026-2034-fokus-transparansi-dan-penataan-aset'],
                [
                    'category_id' => $govCategory->id,
                    'author_id' => $adminId,
                    'title' => 'Fokus Tata Kelola Desa Satriamekar Periode 2026 s.d. 2034: Transparansi Anggaran, Aset Desa, dan Layanan Publik',
                    'excerpt' => 'Kepemimpinan Desa Satriamekar periode 2026 s.d. 2034 menempatkan keterbukaan informasi anggaran, inventarisasi aset desa, dan pelayanan warga sebagai agenda prioritas.',
                    'body' => $sanitizer->clean(
                        '<p>Pemerintah Desa Satriamekar, Kecamatan Tambun Utara, Kabupaten Bekasi menegaskan arah tata kelola pemerintahan desa periode 2026 s.d. 2034 sebagai contoh publikasi portal resmi desa.</p>'
                        .'<p>Agenda prioritas tata kelola meliputi keterbukaan informasi anggaran dana desa kepada masyarakat, penataan serta inventarisasi aset milik desa agar termanfaatkan optimal untuk kepentingan warga, serta peningkatan mutu pelayanan dasar di bidang administrasi, kesehatan, dan pendidikan.</p>'
                        .'<p>Selain itu, Pemerintah Desa juga menekankan pentingnya pengawasan lingkungan bersama unsur masyarakat guna menjaga ketenteraman warga di seluruh wilayah desa.</p>'
                        .'<p><em>Catatan: Artikel ini merupakan contoh konten simulasi untuk pengembangan portal.</em></p>'
                    ),
                    'is_featured' => true,
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                    'reviewed_by' => $adminId,
                    'reviewed_at' => $publishedAt,
                    'meta_title' => 'Fokus Tata Kelola Desa Satriamekar Periode 2026 s.d. 2034',
                    'meta_description' => 'Agenda transparansi anggaran, penataan aset desa, dan peningkatan layanan publik Pemerintah Desa Satriamekar Tambun Utara.',
                ]
            );
        }

        Cache::forget('village_profile.current_payload');
    }
}
