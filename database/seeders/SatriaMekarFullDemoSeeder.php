<?php

namespace Database\Seeders;

use App\Enums\AdministrativeUnitType;
use App\Enums\AnnouncementPriority;
use App\Enums\ContentStatus;
use App\Enums\DemographicDimension;
use App\Enums\EventStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicBreakdown;
use App\Models\DemographicSnapshot;
use App\Models\DocumentCategory;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\HistoryMilestone;
use App\Models\MediaAsset;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\OrganizationalPosition;
use App\Models\PotentialCategory;
use App\Models\PublicDocument;
use App\Models\VillageGreeting;
use App\Models\VillageHistory;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageVideo;
use App\Services\HtmlSanitizerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder data demo lengkap (khusus lingkungan pengembangan/portofolio).
 * Seluruh kontak, nomor telepon/WhatsApp, nama perangkat, dan data UMKM di sini bersifat fiktif/simulasi.
 */
class SatriaMekarFullDemoSeeder extends Seeder
{
    private ?int $adminId = null;

    public function run(): void
    {
        // Pastikan data referensi terverifikasi Desa Satriamekar terisi lebih dulu
        $this->call([
            SatriaMekarReferenceSeeder::class,
            BudgetTransparencySeeder::class,
            DevelopmentMonitoringSeeder::class,
            ServiceGuideAndPpidSeeder::class,
        ]);

        /** @var HtmlSanitizerService $sanitizer */
        $sanitizer = app(HtmlSanitizerService::class);
        $this->adminId = AdminUser::query()->orderBy('id')->value('id');
        $publishedAt = now()->subDays(3);

        // 1. Lengkapi Kontak, Jam Operasional, Media Sosial, Logo Kabupaten Bekasi, & Foto Hero Kantor Desa
        $logoAsset = $this->ensureRealImage(
            filename: 'logo-kabupaten-bekasi.webp',
            altText: 'Logo Resmi Kabupaten Bekasi, Pemerintah Desa Satriamekar',
            caption: 'Lambang Daerah Kabupaten Bekasi (Swatantra Wibawa Mukti)',
            fallbackTitle: 'Logo Resmi Desa Satriamekar',
        );
        $heroAsset = $this->ensureRealImage(
            filename: 'hero-kantor-desa.jpg',
            altText: 'Kantor Pemerintah Desa Satriamekar, Kecamatan Tambun Utara',
            caption: 'Kantor Desa Satriamekar, Jl. Raya Pisangan, Kecamatan Tambun Utara, Kabupaten Bekasi',
            fallbackTitle: 'Kantor Desa Satriamekar',
        );

        $profile = VillageProfile::query()->first();
        if ($profile) {
            $profile->update([
                'phone' => '(021) 555-0100',
                'email' => 'kontak@example.test',
                'whatsapp' => '6280000000001',
                'operational_hours_json' => [
                    'Senin s.d. Kamis: 08.00 s.d. 15.00 WIB',
                    'Jumat: 08.00 s.d. 11.30 WIB',
                    'Sabtu, Minggu & Hari Libur Nasional: Tutup',
                ],
                'social_links_json' => [
                    'instagram' => 'https://example.test/instagram',
                    'facebook' => 'https://example.test/facebook',
                    'youtube' => 'https://example.test/youtube',
                ],
                'logo_media_id' => $logoAsset->id,
                'hero_media_id' => $heroAsset->id,
                'updated_by' => $this->adminId,
            ]);
        }

        // Pasang foto contoh Kepala Desa, Sejarah, & Berita Utama
        $kadesPortrait = $this->ensureRealImage(
            filename: 'portrait-kades.jpg',
            altText: 'Ilustrasi Foto Kepala Desa (Contoh)',
            caption: 'Contoh Kepala Desa Periode 2026 s.d. 2034',
            fallbackTitle: 'Kepala Desa Contoh',
        );

        VillageOfficial::query()
            ->where('name', 'Kepala Desa Contoh')
            ->update(['photo_media_id' => $kadesPortrait->id]);

        VillageGreeting::query()
            ->where('speaker_name', 'Kepala Desa Contoh')
            ->update(['photo_media_id' => $kadesPortrait->id]);

        $history = VillageHistory::query()->first();
        if ($history) {
            $history->update(['cover_media_id' => $heroAsset->id]);
            $milestoneImages = [
                1 => 'kali-bekasi.jpg',
                2 => 'stasiun-tambun.jpg',
                3 => 'musyawarah-desa.jpg',
            ];
            foreach ($milestoneImages as $order => $imgFile) {
                $asset = $this->ensureRealImage($imgFile, "Dokumentasi Lini Masa {$order}", 'Sejarah Desa Satriamekar');
                HistoryMilestone::query()
                    ->where('village_history_id', $history->id)
                    ->where('sort_order', $order)
                    ->update(['media_asset_id' => $asset->id]);
            }
        }

        $musdesAsset = $this->ensureRealImage(
            filename: 'musyawarah-desa.jpg',
            altText: 'Musyawarah & Tata Kelola Pemerintahan Desa Satriamekar',
            caption: 'Forum Tata Kelola Pemerintahan Desa Satriamekar',
            fallbackTitle: 'Tata Kelola Desa Satriamekar',
        );
        NewsPost::query()
            ->where('slug', 'pelantikan-kepala-desa-satriamekar-periode-2026-2034-fokus-transparansi-dan-penataan-aset')
            ->update(['thumbnail_media_id' => $musdesAsset->id]);

        // 2. Pembagian Wilayah Administratif (Kombinasi Referensi Kampung Pisangan / Darmawangsa + Simulasi RW/RT)
        $units = $this->seedAdministrativeUnits();

        // 3. Lengkapi Perangkat Desa pada 7 Jabatan selain Kepala Desa (Data Simulasi)
        $this->seedOfficials();

        // 4. Statistik Agregat Simulasi Tahun 2025 + Breakdown 4 Dimensi untuk Grafik /tabel
        $this->seedDemographics($units);

        // 5. Berita Desa Tambahan Lintas Kategori
        $this->seedNews($sanitizer, $publishedAt);

        // 6. Pengumuman Resmi Aktif
        $this->seedAnnouncements($sanitizer);

        // 7. Agenda Kegiatan Desa
        $this->seedEvents($sanitizer);

        // 8. Potensi Desa
        $this->seedPotentials($units, $publishedAt);

        // 9. Direktori UMKM & Produk Unggulan
        $this->seedUmkm($units, $publishedAt);

        // 10. Dokumen Publik (PDF valid di disk private)
        $this->seedDocuments($publishedAt);

        // 11. Galeri Foto & Video YouTube
        $this->seedGalleryAndVideos($publishedAt);

        Cache::forget('village_profile.current_payload');
    }

    /**
     * @return array<string, AdministrativeUnit>
     */
    private function seedAdministrativeUnits(): array
    {
        $structure = [
            'DSN-01' => [
                'name' => 'Dusun I (Kampung Pisangan Barat)',
                'head' => 'Ketua Dusun I (Contoh)',
                'order' => 1,
                'rws' => [
                    'RW-01' => [
                        'name' => 'RW 001 Kampung Pisangan',
                        'head' => 'Ketua RW 001 (Contoh)',
                        'rts' => ['RT 001', 'RT 002', 'RT 003'],
                    ],
                    'RW-02' => [
                        'name' => 'RW 002 Kampung Pisangan',
                        'head' => 'Ketua RW 002 (Contoh)',
                        'rts' => ['RT 001', 'RT 002'],
                    ],
                ],
            ],
            'DSN-02' => [
                'name' => 'Dusun II (Kampung Pisangan Timur)',
                'head' => 'Ketua Dusun II (Contoh)',
                'order' => 2,
                'rws' => [
                    'RW-03' => [
                        'name' => 'RW 003 Kampung Pisangan',
                        'head' => 'Ketua RW 003 (Contoh)',
                        'rts' => ['RT 001', 'RT 002'],
                    ],
                    'RW-04' => [
                        'name' => 'RW 004 Kampung Pisangan',
                        'head' => 'Ketua RW 004 (Contoh)',
                        'rts' => ['RT 008', 'RT 009'],
                    ],
                ],
            ],
            'DSN-03' => [
                'name' => 'Dusun III (Kawasan Perumahan & Darmawangsa)',
                'head' => 'Ketua Dusun III (Contoh)',
                'order' => 3,
                'rws' => [
                    'RW-07' => [
                        'name' => 'RW 007 Kampung Pisangan / Perumahan',
                        'head' => 'Ketua RW 007 (Contoh)',
                        'rts' => ['RT 014', 'RT 015'],
                    ],
                    'RW-08' => [
                        'name' => 'RW 008 Darmawangsa Residence',
                        'head' => 'Ketua RW 008 (Contoh)',
                        'rts' => ['RT 001', 'RT 002'],
                    ],
                ],
            ],
        ];

        $dusunMap = [];
        foreach ($structure as $dusunCode => $dusunData) {
            $dusun = AdministrativeUnit::query()->updateOrCreate(
                ['unit_code' => $dusunCode],
                [
                    'parent_id' => null,
                    'unit_type' => AdministrativeUnitType::Dusun,
                    'unit_name' => $dusunData['name'],
                    'head_name' => $dusunData['head'],
                    'head_name_public' => true,
                    'sort_order' => $dusunData['order'],
                    'is_active' => true,
                ]
            );
            $dusunMap[$dusunCode] = $dusun;

            $rwOrder = 1;
            foreach ($dusunData['rws'] as $rwCode => $rwData) {
                $rw = AdministrativeUnit::query()->updateOrCreate(
                    ['unit_code' => $rwCode],
                    [
                        'parent_id' => $dusun->id,
                        'unit_type' => AdministrativeUnitType::Rw,
                        'unit_name' => $rwData['name'],
                        'head_name' => $rwData['head'],
                        'head_name_public' => true,
                        'sort_order' => $rwOrder++,
                        'is_active' => true,
                    ]
                );

                $rtOrder = 1;
                foreach ($rwData['rts'] as $rtName) {
                    $rtNum = str_replace('RT ', '', $rtName);
                    $rtCode = "{$rwCode}-RT-{$rtNum}";
                    AdministrativeUnit::query()->updateOrCreate(
                        ['unit_code' => $rtCode],
                        [
                            'parent_id' => $rw->id,
                            'unit_type' => AdministrativeUnitType::Rt,
                            'unit_name' => "{$rtName} / {$rwData['name']}",
                            'head_name' => "Ketua {$rtName}",
                            'head_name_public' => false,
                            'sort_order' => $rtOrder++,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        return $dusunMap;
    }

    private function seedOfficials(): void
    {
        $dummyOfficials = [
            'SEKDES' => [
                'name' => 'Sekretaris Desa (Contoh)',
                'bio' => 'Mengkoordinasikan administrasi kesekretariatan, ketatausahaan, dan penyusunan laporan penyelenggaraan pemerintahan desa.',
                'order' => 2,
            ],
            'KAUR_TU' => [
                'name' => 'Kaur Tata Usaha & Umum (Contoh)',
                'bio' => 'Mengelola urusan ketatausahaan, arsip surat-menyurat, perlengkapan kantor desa, dan administrasi umum.',
                'order' => 3,
            ],
            'KAUR_KEU' => [
                'name' => 'Kaur Keuangan (Contoh)',
                'bio' => 'Melaksanakan penatausahaan keuangan desa, verifikasi anggaran APBDes, dan pelaporan pertanggungjawaban.',
                'order' => 4,
            ],
            'KAUR_PER' => [
                'name' => 'Kaur Perencanaan (Contoh)',
                'bio' => 'Menyusun rencana kerja pembangunan desa (RKPDes/RPJMDes), inventarisasi data pembangunan, dan evaluasi program.',
                'order' => 5,
            ],
            'KASI_PEM' => [
                'name' => 'Kasi Pemerintahan (Contoh)',
                'bio' => 'Membantu Kepala Desa dalam tata pemerintahan wilayah, koordinasi RT/RW, ketertiban umum, dan administrasi pertanahan.',
                'order' => 6,
            ],
            'KASI_KESRA' => [
                'name' => 'Kasi Kesejahteraan (Contoh)',
                'bio' => 'Mengkoordinasikan program kesejahteraan sosial, pendidikan, kesehatan masyarakat, posyandu, dan kepemudaan.',
                'order' => 7,
            ],
            'KASI_PEL' => [
                'name' => 'Kasi Pelayanan (Contoh)',
                'bio' => 'Melayani pengurusan surat pengantar administrasi kependudukan serta peningkatan mutu pelayanan publik warga.',
                'order' => 8,
            ],
        ];

        $positions = OrganizationalPosition::query()->pluck('id', 'position_code');

        foreach ($dummyOfficials as $code => $item) {
            $posId = $positions[$code] ?? null;
            if (! $posId) {
                continue;
            }

            VillageOfficial::query()->updateOrCreate(
                ['position_id' => $posId, 'name' => $item['name']],
                [
                    'bio' => $item['bio'],
                    'term_start' => '2024-01-01',
                    'term_end' => '2030-12-31',
                    'display_order' => $item['order'],
                    'is_active' => true,
                    'status' => ContentStatus::Published,
                ]
            );
        }
    }

    /**
     * @param  array<string, AdministrativeUnit>  $units
     */
    private function seedDemographics(array $units): void
    {
        $snapshot = DemographicSnapshot::query()->updateOrCreate(
            [
                'period_year' => 2025,
                'period_key' => 'semester_2',
            ],
            [
                'period_date' => '2025-12-31',
                'population_total' => 69420,
                'male_total' => 35110,
                'female_total' => 34310,
                'household_total' => 21450,
                'source_note' => 'Rekapitulasi Agregat Kependudukan Desa Satriamekar Semester II Tahun 2025',
                'indicator_notes' => 'Disajikan dalam bentuk data agregat kelompok usia, pendidikan, pekerjaan, dan distribusi dusun tanpa mencantumkan data pribadi warga.',
                'status' => ContentStatus::Published,
                'created_by' => $this->adminId,
                'reviewed_by' => $this->adminId,
                'reviewed_at' => now()->subDays(2),
                'published_at' => now()->subDays(2),
            ]
        );

        $breakdowns = [
            // Kelompok Usia (Total = 69.420)
            [DemographicDimension::AgeGroup, '0 hingga 14 Tahun (Anak & Pelajar SD/SMP)', null, 17850, 1],
            [DemographicDimension::AgeGroup, '15 hingga 29 Tahun (Pemuda & Angkatan Kerja Muda)', null, 18420, 2],
            [DemographicDimension::AgeGroup, '30 hingga 49 Tahun (Usia Produktif Utama)', null, 20640, 3],
            [DemographicDimension::AgeGroup, '50 hingga 64 Tahun (Pra-Lansia)', null, 8910, 4],
            [DemographicDimension::AgeGroup, '65+ Tahun (Lansia)', null, 3600, 5],

            // Tingkat Pendidikan (Total = 69.420)
            [DemographicDimension::Education, 'Belum / Tidak Tamat SD', null, 11240, 1],
            [DemographicDimension::Education, 'SD / Sederajat', null, 12850, 2],
            [DemographicDimension::Education, 'SMP / Sederajat', null, 14680, 3],
            [DemographicDimension::Education, 'SMA / SMK / Sederajat', null, 23920, 4],
            [DemographicDimension::Education, 'Diploma / Sarjana (D3/S1/S2)', null, 6730, 5],

            // Jenis Pekerjaan (Total = 69.420)
            [DemographicDimension::Occupation, 'Karyawan Swasta / Industri', null, 21450, 1],
            [DemographicDimension::Occupation, 'Wiraswasta & Pelaku UMKM', null, 9840, 2],
            [DemographicDimension::Occupation, 'Pelajar / Mahasiswa', null, 16210, 3],
            [DemographicDimension::Occupation, 'Mengurus Rumah Tangga', null, 14630, 4],
            [DemographicDimension::Occupation, 'Pertanian, Jasa, & ASN/TNI/Polri', null, 7290, 5],

            // Distribusi Wilayah / Dusun (Total = 69.420)
            [DemographicDimension::Region, 'Dusun I (Kampung Pisangan Barat)', $units['DSN-01']->id ?? null, 19450, 1],
            [DemographicDimension::Region, 'Dusun II (Kampung Pisangan Timur)', $units['DSN-02']->id ?? null, 22310, 2],
            [DemographicDimension::Region, 'Dusun III (Kawasan Perumahan & Darmawangsa)', $units['DSN-03']->id ?? null, 27660, 3],
        ];

        DemographicBreakdown::query()->where('snapshot_id', $snapshot->id)->delete();

        foreach ($breakdowns as [$dimension, $categoryName, $unitId, $count, $sort]) {
            DemographicBreakdown::query()->updateOrCreate(
                [
                    'snapshot_id' => $snapshot->id,
                    'dimension' => $dimension->value,
                    'category_name' => $categoryName,
                ],
                [
                    'administrative_unit_id' => $unitId,
                    'population_count' => $count,
                    'sort_order' => $sort,
                ]
            );
        }
    }

    private function seedNews(HtmlSanitizerService $sanitizer, Carbon $publishedAt): void
    {
        if (! $this->adminId) {
            return;
        }

        $categories = NewsCategory::query()->pluck('id', 'slug');

        $articles = [
            [
                'category' => 'pembangunan-desa',
                'slug' => 'normalisasi-saluran-air-dan-kesiapsiagaan-sungai-kali-bekasi',
                'title' => 'Kerja Bakti Normalisasi Drainase & Pemantauan Aliran Kali Bekasi Wilayah Barat',
                'excerpt' => 'Warga bersama perangkat dusun melakukan pembersihan saluran drainase utama di koridor Kampung Pisangan untuk mengantisipasi genangan musim hujan.',
                'body' => '<p>Pemerintah Desa Satriamekar bersama pengurus RW/RT dan warga Kampung Pisangan melaksanakan kerja bakti pembersihan saluran drainase penghubung menuju aliran Kali Bekasi di sisi barat desa.</p><p>Kegiatan difokuskan pada pengangkatan endapan lumpur serta sampah rumah tangga di titik rawan sumbatan sepanjang koridor Jl. Raya Pisangan agar aliran air berjalan lancar saat curah hujan tinggi.</p>',
                'days_ago' => 4,
                'image' => 'kali-bekasi.jpg',
                'thumb_title' => 'Normalisasi Drainase & Kali Bekasi',
                'thumb_sub' => 'PEMBANGUNAN DESA SATRIAMEKAR',
                'accent' => [24, 84, 128],
            ],
            [
                'category' => 'kesehatan-posyandu',
                'slug' => 'layanan-posyandu-terintegrasi-balita-dan-lansia-rw-04-kp-pisangan',
                'title' => 'Layanan Posyandu Terintegrasi Balita, Ibu Hamil, dan Lansia di Kp. Pisangan',
                'excerpt' => 'Kader kesehatan desa menggelar penimbangan balita, edukasi gizi keluarga, dan pemeriksaan tekanan darah bagi warga lanjut usia.',
                'body' => '<p>Posyandu di lingkungan Kampung Pisangan terus mengoptimalkan pelayanan kesehatan dasar warga melalui pemeriksaan rutin tumbuh kembang balita, pemberian makanan tambahan (PMT), serta pengecekan kesehatan berkala bagi lansia.</p><p>Warga diimbau membawa buku KIA secara rutin setiap bulan sesuai jadwal masing-masing RW.</p>',
                'days_ago' => 6,
                'image' => 'posyandu.jpg',
                'thumb_title' => 'Posyandu Terintegrasi Warga',
                'thumb_sub' => 'KESEHATAN & POSYANDU',
                'accent' => [27, 75, 117],
            ],
            [
                'category' => 'ekonomi-umkm',
                'slug' => 'pendampingan-kemasan-dan-pemasaran-digital-umkm-satriamekar',
                'title' => 'Pendampingan Kemasan Produk dan Pemasaran Digital bagi Pelaku UMKM Desa',
                'excerpt' => 'Puluhan pelaku usaha kuliner olahan dan konveksi di Desa Satriamekar mengikuti pelatihan pencatatan usaha serta promosi produk lokal.',
                'body' => '<p>Dalam rangka memperkuat ekonomi keluarga, Pemerintah Desa Satriamekar mendorong pendataan dan pendampingan pelaku UMKM di kawasan Kampung Pisangan maupun klaster perumahan Darmawangsa Residence.</p><p>Pelaku usaha yang telah menyetujui penayangan profil publik kini dapat ditampilkan melalui menu Direktori UMKM pada situs resmi desa.</p>',
                'days_ago' => 9,
                'image' => 'umkm-kue-bekasi.jpg',
                'thumb_title' => 'Pelatihan UMKM & Produk Lokal',
                'thumb_sub' => 'EKONOMI & UMKM DESA',
                'accent' => [70, 153, 203],
            ],
            [
                'category' => 'pendidikan-budaya',
                'slug' => 'sinergi-literasi-sekolah-dasar-dan-karang-taruna-satriamekar',
                'title' => 'Sinergi Kegiatan Literasi & Kebersihan Lingkungan bersama SD Negeri di Satriamekar',
                'excerpt' => 'Karang Taruna dan tokoh masyarakat berkolaborasi mendukung gerakan sekolah bersih serta taman baca warga.',
                'body' => '<p>Keberadaan fasilitas pendidikan seperti SDN Satria Mekar 01 dan SDN Satria Mekar 02 di koridor utama desa menjadi pusat tumbuhnya kegiatan literasi dan pembinaan karakter generasi muda.</p><p>Melalui kolaborasi kader pemuda dan orang tua siswa, kegiatan pojok baca akhir pekan kembali digiatkan untuk anak usia sekolah dasar.</p>',
                'days_ago' => 12,
                'image' => 'literasi-sd.jpg',
                'thumb_title' => 'Gerakan Literasi & Pemuda',
                'thumb_sub' => 'PENDIDIKAN & BUDAYA',
                'accent' => [16, 47, 75],
            ],
            [
                'category' => 'kemasyarakatan',
                'slug' => 'rapat-koordinasi-ketertiban-dan-siskamling-lintas-rw-tambun-utara',
                'title' => 'Rapat Koordinasi Keamanan Lingkungan & Ronda Malam Lintas RW Desa Satriamekar',
                'excerpt' => 'Pengurus RW dari Kampung Pisangan hingga kawasan Darmawangsa Residence menyepakati penguatan komunikasi keamanan lingkungan.',
                'body' => '<p>Pemerintah Desa Satriamekar memfasilitasi pertemuan rutin pengurus RT, RW, dan unsur keamanan lingkungan guna menjaga ketertiban wilayah permukiman di Tambun Utara.</p>',
                'days_ago' => 15,
                'image' => 'gotong-royong.jpg',
                'thumb_title' => 'Koordinasi Siskamling Lintas RW',
                'thumb_sub' => 'KEMASYARAKATAN DESA',
                'accent' => [15, 47, 72],
            ],
        ];

        foreach ($articles as $item) {
            $categoryId = $categories[$item['category']] ?? $categories->first();
            if (! $categoryId) {
                continue;
            }

            $thumb = $this->ensureRealImage(
                filename: $item['image'],
                altText: $item['title'],
                caption: $item['thumb_sub'],
                fallbackTitle: $item['thumb_title']
            );

            $date = $publishedAt->copy()->subDays($item['days_ago']);

            NewsPost::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryId,
                    'author_id' => $this->adminId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'body' => $sanitizer->clean($item['body']),
                    'thumbnail_media_id' => $thumb->id,
                    'is_featured' => false,
                    'status' => ContentStatus::Published,
                    'published_at' => $date,
                    'reviewed_by' => $this->adminId,
                    'reviewed_at' => $date,
                    'meta_title' => Str::limit($item['title'], 155, ''),
                    'meta_description' => Str::limit($item['excerpt'], 280, ''),
                ]
            );
        }
    }

    private function seedAnnouncements(HtmlSanitizerService $sanitizer): void
    {
        $items = [
            [
                'slug' => 'jadwal-layanan-administrasi-kantor-desa-satriamekar-2026',
                'title' => 'Jadwal Pelayanan Administrasi Kantor Desa Satriamekar',
                'priority' => AnnouncementPriority::Penting,
                'content' => '<p>Pelayanan administrasi warga di Kantor Desa Satriamekar (Jl. Raya Pisangan) buka hari <strong>Senin s.d. Kamis pukul 08.00 s.d. 15.00 WIB</strong> dan <strong>Jumat pukul 08.00 s.d. 11.30 WIB</strong>. Warga dimohon membawa surat pengantar RT/RW serta dokumen pendukung asli.</p>',
                'starts_days_ago' => 5,
                'ends_days_ahead' => 90,
            ],
            [
                'slug' => 'imbauan-kesiapsiagaan-curah-hujan-dan-debit-kali-bekasi',
                'title' => 'Imbauan Kesiapsiagaan Cuaca Hujan & Pemantauan Debit Air Kali Bekasi',
                'priority' => AnnouncementPriority::Penting,
                'content' => '<p>Sehubungan dengan meningkatnya intensitas hujan di wilayah Bekasi, warga di sekitar bantaran Kali Bekasi dan saluran drainase lingkungan diimbau menjaga kebersihan selokan serta segera melapor ke pengurus RT/RW apabila terjadi kenaikan debit air.</p>',
                'starts_days_ago' => 3,
                'ends_days_ahead' => 60,
            ],
            [
                'slug' => 'jadwal-posyandu-serentak-balita-dan-lansia-kp-pisangan',
                'title' => 'Jadwal Posyandu Rutin Balita & Lansia Minggu Kedua Bulan Ini',
                'priority' => AnnouncementPriority::Info,
                'content' => '<p>Kegiatan Posyandu Balita, Ibu Hamil, dan Lansia dilaksanakan serentak sesuai jadwal kader pada masing-masing balai RW di Kampung Pisangan dan kawasan perumahan Darmawangsa Residence mulai pukul 08.30 WIB.</p>',
                'starts_days_ago' => 2,
                'ends_days_ahead' => 45,
            ],
            [
                'slug' => 'pendaftaran-pemutakhiran-direktori-umkm-desa-satriamekar',
                'title' => 'Pendataan & Pemutakhiran Direktori UMKM Warga Desa Satriamekar',
                'priority' => AnnouncementPriority::Info,
                'content' => '<p>Pelaku usaha mikro, kecil, dan menengah yang berdomisili usaha di Desa Satriamekar dapat mendaftarkan profil usahanya melalui perangkat RW setempat atau loket pelayanan kantor desa untuk ditayangkan pada portal resmi desa (dengan persetujuan pemilik usaha).</p>',
                'starts_days_ago' => 1,
                'ends_days_ahead' => 120,
            ],
        ];

        foreach ($items as $item) {
            Announcement::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'content' => $sanitizer->clean($item['content']),
                    'priority' => $item['priority'],
                    'starts_at' => now()->subDays($item['starts_days_ago']),
                    'ends_at' => now()->addDays($item['ends_days_ahead']),
                    'status' => ContentStatus::Published,
                    'created_by' => $this->adminId,
                    'reviewed_by' => $this->adminId,
                    'reviewed_at' => now()->subDays(1),
                ]
            );
        }
    }

    private function seedEvents(HtmlSanitizerService $sanitizer): void
    {
        $events = [
            [
                'slug' => 'musyawarah-desa-penyusunan-rkpdes-2027-satriamekar',
                'title' => 'Musyawarah Desa (Musdes) Penyusunan Rencana Kerja Pemerintah Desa',
                'description' => '<p>Forum musyawarah bersama BPD, perangkat desa, tokoh masyarakat, dan perwakilan RT/RW se-Desa Satriamekar untuk merumuskan prioritas pembangunan fisik, tata kelola aset, dan pemberdayaan warga.</p>',
                'starts_at' => now()->addDays(7)->setTime(9, 0),
                'ends_at' => now()->addDays(7)->setTime(13, 0),
                'location' => 'Aula Kantor Desa Satriamekar, Jl. Raya Pisangan',
                'organizer_name' => 'Pemerintah Desa & BPD Satriamekar',
                'event_status' => EventStatus::Upcoming,
                'image' => 'musyawarah-desa.jpg',
            ],
            [
                'slug' => 'kerja-bakti-bersih-lingkungan-koridor-jl-raya-pisangan',
                'title' => 'Gerakan Jumat Bersih & Penataan Saluran Air Jl. Raya Pisangan',
                'description' => '<p>Aksi gotong royong bersama aparat desa, kader lingkungan, dan warga dalam membersihkan bahu jalan serta saluran air di koridor Kampung Pisangan.</p>',
                'starts_at' => now()->addDays(12)->setTime(7, 30),
                'ends_at' => now()->addDays(12)->setTime(10, 30),
                'location' => 'Sepanjang Jl. Raya Pisangan, Kp. Pisangan',
                'organizer_name' => 'Kasi Kesejahteraan & Karang Taruna',
                'event_status' => EventStatus::Upcoming,
                'image' => 'gotong-royong-sungai.jpg',
            ],
            [
                'slug' => 'bazar-umkm-dan-cek-kesehatan-gratis-satriamekar',
                'title' => 'Bazar Produk UMKM Lokal & Pemeriksaan Kesehatan Gratis Warga',
                'description' => '<p>Menghadirkan stan kuliner olahan dan kerajinan pelaku UMKM Desa Satriamekar disertai layanan pemeriksaan tekanan darah dan gula darah gratis bagi masyarakat umum.</p>',
                'starts_at' => now()->addDays(20)->setTime(8, 0),
                'ends_at' => now()->addDays(20)->setTime(14, 0),
                'location' => 'Lapangan / Area Terbuka Darmawangsa Residence & Kp. Pisangan',
                'organizer_name' => 'TP-PKK, UMKM Desa & Puskesmas Tambun Utara',
                'event_status' => EventStatus::Upcoming,
                'image' => 'umkm-kue-bekasi.jpg',
            ],
            [
                'slug' => 'pelantikan-dan-serah-terima-jabatan-kepala-desa-2026',
                'title' => 'Tasyakuran & Konsolidasi Awal Masa Bakti Kepala Desa Periode 2026 s.d. 2034',
                'description' => '<p>Pertemuan silaturahmi perangkat desa, BPD, ketua RT/RW, dan tokoh masyarakat usai pelantikan Kepala Desa Satriamekar periode 2026 s.d. 2034.</p>',
                'starts_at' => now()->subDays(10)->setTime(9, 0),
                'ends_at' => now()->subDays(10)->setTime(12, 0),
                'location' => 'Kantor Desa Satriamekar',
                'organizer_name' => 'Pemerintah Desa Satriamekar',
                'event_status' => EventStatus::Completed,
                'image' => 'hero-kantor-desa.jpg',
            ],
        ];

        foreach ($events as $item) {
            $cover = $this->ensureRealImage(
                filename: $item['image'],
                altText: $item['title'],
                caption: 'Agenda Desa Satriamekar',
                fallbackTitle: $item['title']
            );

            Event::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'description' => $sanitizer->clean($item['description']),
                    'starts_at' => $item['starts_at'],
                    'ends_at' => $item['ends_at'],
                    'location' => $item['location'],
                    'organizer_name' => $item['organizer_name'],
                    'event_status' => $item['event_status'],
                    'publish_status' => ContentStatus::Published,
                    'cover_media_id' => $cover->id,
                    'created_by' => $this->adminId,
                ]
            );
        }
    }

    /**
     * @param  array<string, AdministrativeUnit>  $units
     */
    private function seedPotentials(array $units, Carbon $publishedAt): void
    {
        $categories = PotentialCategory::query()->pluck('id', 'slug');

        $potentials = [
            [
                'category' => 'pertanian-perkebunan',
                'slug' => 'pekarangan-produktif-dan-hortikultura-tambun-utara',
                'title' => 'Pekarangan Produktif & Tanaman Hortikultura Warga Kp. Pisangan',
                'description' => '<p>Pemanfaatan lahan pekarangan serta sisa lahan produktif di wilayah Kampung Pisangan untuk budidaya sayuran hidroponik, cabai, dan tanaman pangan keluarga guna mendukung ketahanan pangan rumah tangga.</p>',
                'location' => 'Kampung Pisangan, Dusun I & II',
                'unit_code' => 'DSN-01',
                'lat' => -6.192410,
                'lng' => 107.043920,
                'featured' => true,
                'image' => 'hidroponik.jpg',
            ],
            [
                'category' => 'peternakan-perikanan',
                'slug' => 'budidaya-ikan-lele-dan-nila-kolam-terpal-satriamekar',
                'title' => 'Budidaya Ikan Lele & Nila Sistem Kolam Terpal Kelompok Warga',
                'description' => '<p>Kelompok pembudidaya ikan air tawar memanfaatkan kolam terpal skala rumah tangga di sekitar aliran air Kampung Pisangan untuk memenuhi pasokan ikan konsumsi segar di wilayah Tambun Utara.</p>',
                'location' => 'Kampung Pisangan Timur, RW 004',
                'unit_code' => 'DSN-02',
                'lat' => -6.193250,
                'lng' => 107.046100,
                'featured' => true,
                'image' => 'kolam-lele.jpg',
            ],
            [
                'category' => 'kerajinan-industri-lokal',
                'slug' => 'sentra-konveksi-rumahan-dan-olahan-kuliner-bekasi',
                'title' => 'Sentra Konveksi Rumahan & Olahan Kuliner Khas Bekasi',
                'description' => '<p>Usaha mikro warga di bidang jahit seragam, sablon kaos komunitas, hingga kue kering tradisional khas Bekasi menjadi penggerak utama ekonomi kreatif di kawasan Jl. Raya Pisangan.</p>',
                'location' => 'Koridor Jl. Raya Pisangan',
                'unit_code' => 'DSN-02',
                'lat' => -6.192843,
                'lng' => 107.044950,
                'featured' => true,
                'image' => 'konveksi.jpg',
            ],
            [
                'category' => 'wisata-kebudayaan',
                'slug' => 'ruang-interaksi-warga-dan-taman-komunitas-darmawangsa',
                'title' => 'Ruang Interaksi Warga & Kawasan Penataan Saluran Air Lingkungan',
                'description' => '<p>Area terbuka publik dan fasilitas olahraga warga di sekitar kawasan perumahan serta koridor perairan desa menjadi pusat kegiatan komunitas dan penghijauan Desa Satriamekar.</p>',
                'location' => 'Dusun III / Kawasan Perumahan Darmawangsa',
                'unit_code' => 'DSN-03',
                'lat' => -6.190950,
                'lng' => 107.048400,
                'featured' => false,
                'image' => 'situ-burangkeng.jpg',
            ],
        ];

        foreach ($potentials as $item) {
            $categoryId = $categories[$item['category']] ?? $categories->first();
            if (! $categoryId) {
                continue;
            }

            $cover = $this->ensureRealImage(
                filename: $item['image'],
                altText: $item['title'],
                caption: 'Potensi Desa Satriamekar',
                fallbackTitle: $item['title']
            );

            VillagePotential::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryId,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'location' => $item['location'],
                    'administrative_unit_id' => $units[$item['unit_code']]->id ?? null,
                    'latitude' => $item['lat'],
                    'longitude' => $item['lng'],
                    'cover_media_id' => $cover->id,
                    'source_note' => 'Dokumentasi potensi wilayah Desa Satriamekar',
                    'is_featured' => $item['featured'],
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                ]
            );
        }
    }

    /**
     * @param  array<string, AdministrativeUnit>  $units
     */
    private function seedUmkm(array $units, Carbon $publishedAt): void
    {
        $categories = BusinessCategory::query()->pluck('id', 'slug');

        $businesses = [
            [
                'code' => 'UMKM-SM-001',
                'category' => 'kuliner-makanan-olahan',
                'slug' => 'dapur-kue-khas-bekasi-hj-rohimah',
                'name' => 'Dapur Kue Khas Bekasi (Contoh Usaha)',
                'owner' => 'Pemilik Usaha Contoh 1',
                'unit' => 'DSN-01',
                'phone' => '080000001101',
                'consent' => true,
                'consent_note' => 'Pemilik usaha menyetujui penayangan kontak resmi pada direktori UMKM desa.',
                'description' => 'Memproduksi aneka kue tradisional khas Bekasi seperti kue akar kelapa, rengginang, dan kue bawang renyah secara higienis untuk pesanan harian maupun hajatan.',
                'featured' => true,
                'image' => 'umkm-kue-bekasi.jpg',
                'products' => [
                    [
                        'slug' => 'kue-akar-kelapa-renyah-500gr',
                        'name' => 'Kue Akar Kelapa Khas Bekasi (Toples 500g)',
                        'description' => 'Renyah gurih dengan santan segar dan wijen pilihan tanpa bahan pengawet.',
                        'packaging' => 'Toples mika tersegel 500 gram',
                        'certification' => 'P-IRT & Halal',
                        'price' => 'Rp 35.000',
                        'image' => 'umkm-kue-bekasi.jpg',
                        'featured' => true,
                    ],
                    [
                        'slug' => 'rengginang-ketan-bawang-gurih',
                        'name' => 'Rengginang Ketan Bawang Siap Saji',
                        'description' => 'Terbuat dari beras ketan pilihan dengan bumbu bawang putih dan terasi khas.',
                        'packaging' => 'Kemasan pouch zipper 350 gram',
                        'certification' => 'Produk Rumah Tangga',
                        'price' => 'Rp 28.000',
                        'image' => 'rengginang.jpg',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'code' => 'UMKM-SM-002',
                'category' => 'kerajinan-konveksi',
                'slug' => 'konveksi-karya-pisangan-tambun',
                'name' => 'Konveksi & Sablon Karya Pisangan (Contoh Usaha)',
                'owner' => 'Pemilik Usaha Contoh 2',
                'unit' => 'DSN-02',
                'phone' => '080000002202',
                'consent' => true,
                'consent_note' => 'Pemilik menyetujui publikasi nomor WhatsApp layanan pesanan usaha.',
                'description' => 'Melayani pembuatan seragam kerja, kaos olahraga sekolah, baju komunitas RT/RW, dan bordir komputer di koridor Jl. Raya Pisangan.',
                'featured' => true,
                'image' => 'konveksi.jpg',
                'products' => [
                    [
                        'slug' => 'kaos-seragam-kegiatan-komunitas-cotton-combed',
                        'name' => 'Kaos Komunitas & Karang Taruna (Cotton Combed 24s)',
                        'description' => 'Sablon plastisol awet, bahan adem, menerima pemesanan minimal 12 pcs.',
                        'packaging' => 'Satuan plastik OPP rapi',
                        'certification' => 'Garansi Jahitan Lokal',
                        'price' => 'Mulai Rp 65.000 / pcs',
                        'image' => 'konveksi.jpg',
                        'featured' => true,
                    ],
                ],
            ],
            [
                'code' => 'UMKM-SM-003',
                'category' => 'pertanian-pangan',
                'slug' => 'kebun-hidroponik-segar-satriamekar',
                'name' => 'Kebun Hidroponik Segar (Contoh Usaha)',
                'owner' => 'Pemilik Usaha Contoh 3',
                'unit' => 'DSN-01',
                'phone' => '080000003303',
                'consent' => true,
                'consent_note' => 'Persetujuan publikasi nomor pemesanan sayur segar warga.',
                'description' => 'Budidaya sayuran hijau hidroponik bebas pestisida seperti pakcoy, selada, dan bayam brazil yang dipanen segar setiap pagi.',
                'featured' => true,
                'image' => 'hidroponik.jpg',
                'products' => [
                    [
                        'slug' => 'paket-sayur-hidroponik-segar-pakcoy-selada',
                        'name' => 'Paket Sayur Hidroponik Segar (Pakcoy & Selada)',
                        'description' => 'Dipanen langsung dari instalasi hidroponik lokal tanpa pestisida kimia.',
                        'packaging' => 'Pack 250g hingga 500g segar',
                        'certification' => 'Bebas Pestisida',
                        'price' => 'Rp 15.000 / pack',
                        'image' => 'hidroponik.jpg',
                        'featured' => true,
                    ],
                ],
            ],
            [
                'code' => 'UMKM-SM-004',
                'category' => 'peternakan-perikanan',
                'slug' => 'tambak-lele-berkah-pisangan',
                'name' => 'Budidaya Lele & Bumbu Kuning (Contoh Usaha)',
                'owner' => 'Pemilik Usaha Contoh 4',
                'unit' => 'DSN-02',
                'phone' => '080000004404',
                'consent' => true,
                'consent_note' => 'Setuju menampilkan nomor kontak pemesanan.',
                'description' => 'Menyediakan ikan lele konsumsi segar maupun lele ungkep bumbu kuning siap goreng untuk kebutuhan rumah tangga dan warung makan.',
                'featured' => false,
                'image' => 'kolam-lele.jpg',
                'products' => [
                    [
                        'slug' => 'lele-ungkep-bumbu-kuning-siap-goreng',
                        'name' => 'Lele Ungkep Bumbu Kuning Vakum (Isi 4 Ekor)',
                        'description' => 'Sudah dibersihkan dan dibumbui rempah kuning lengkap, praktis tinggal goreng.',
                        'packaging' => 'Kemasan vakum higienis 500 gram',
                        'certification' => 'Pangan Segar Lokal',
                        'price' => 'Rp 32.000',
                        'image' => 'kolam-lele.jpg',
                        'featured' => false,
                    ],
                ],
            ],
            [
                'code' => 'UMKM-SM-005',
                'category' => 'jasa-perdagangan',
                'slug' => 'jasa-servis-pendingin-dan-elektronik-darmawangsa',
                'name' => 'Jasa Teknisi AC & Elektronik (Contoh Usaha)',
                'owner' => 'Pemilik Usaha Contoh 5',
                'unit' => 'DSN-03',
                'phone' => '080000005505',
                'consent' => false,
                'consent_note' => 'Kontak pribadi belum dipublikasikan sesuai persetujuan pemilik usaha.',
                'description' => 'Jasa perawatan cuci AC, isi ulang freon, serta perbaikan mesin cuci untuk kawasan perumahan Darmawangsa Residence dan sekitarnya.',
                'featured' => false,
                'image' => 'servis-ac.jpg',
                'products' => [
                    [
                        'slug' => 'paket-cuci-dan-perawatan-ac-rumah-tangga',
                        'name' => 'Paket Cuci & Pengecekan AC Split 0.5 hingga 1 PK',
                        'description' => 'Pembersihan unit indoor/outdoor dan pengecekan tekanan freon berkala.',
                        'packaging' => 'Layanan panggilan area Tambun Utara',
                        'certification' => 'Garansi Pengerjaan 14 Hari',
                        'price' => 'Rp 75.000 / unit',
                        'image' => 'servis-ac.jpg',
                        'featured' => false,
                    ],
                ],
            ],
        ];

        foreach ($businesses as $biz) {
            $categoryId = $categories[$biz['category']] ?? $categories->first();
            $unitId = $units[$biz['unit']]->id ?? $units['DSN-01']->id;
            if (! $categoryId || ! $unitId) {
                continue;
            }

            $cover = $this->ensureRealImage(
                filename: $biz['image'],
                altText: $biz['name'],
                caption: 'Direktori UMKM Satriamekar',
                fallbackTitle: $biz['name']
            );

            $profile = BusinessProfile::query()->updateOrCreate(
                ['slug' => $biz['slug']],
                [
                    'category_id' => $categoryId,
                    'business_code' => $biz['code'],
                    'business_name' => $biz['name'],
                    'description' => $biz['description'],
                    'owner_display_name' => $biz['owner'],
                    'administrative_unit_id' => $unitId,
                    'public_phone' => $biz['phone'],
                    'public_contact_consent' => $biz['consent'],
                    'consent_note' => $biz['consent_note'],
                    'cover_media_id' => $cover->id,
                    'is_featured' => $biz['featured'],
                    'is_active' => true,
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                ]
            );

            foreach ($biz['products'] as $prod) {
                $prodImg = $this->ensureRealImage(
                    filename: $prod['image'],
                    altText: $prod['name'],
                    caption: $biz['name'],
                    fallbackTitle: $prod['name']
                );

                BusinessProduct::query()->updateOrCreate(
                    ['slug' => $prod['slug']],
                    [
                        'business_id' => $profile->id,
                        'product_name' => $prod['name'],
                        'description' => $prod['description'],
                        'packaging_info' => $prod['packaging'],
                        'certification_note' => $prod['certification'],
                        'price_label' => $prod['price'],
                        'price_updated_at' => now()->toDateString(),
                        'media_asset_id' => $prodImg->id,
                        'is_featured' => $prod['featured'],
                        'status' => ContentStatus::Published,
                    ]
                );
            }
        }
    }

    private function seedDocuments(Carbon $publishedAt): void
    {
        $categories = DocumentCategory::query()->pluck('id', 'slug');

        $documents = [
            [
                'category' => 'peraturan-desa',
                'slug' => 'perdes-keterbukaan-informasi-dan-aset-desa-2026',
                'number' => 'Perdes No. 01 Tahun 2026',
                'title' => 'Peraturan Desa tentang Keterbukaan Informasi Publik & Pengelolaan Aset Desa',
                'description' => 'Regulasi desa mengenai standar layanan informasi publik dan tata kelola inventaris aset desa.',
                'year' => 2026,
                'featured' => true,
            ],
            [
                'category' => 'perencanaan-desa',
                'slug' => 'ringkasan-rkpdes-desa-satriamekar-tahun-2026',
                'number' => 'RKPDes Tahun 2026',
                'title' => 'Ringkasan Rencana Kerja Pemerintah Desa (RKPDes) Tahun Anggaran 2026',
                'description' => 'Dokumen ringkasan program prioritas pembangunan infrastruktur jalan lingkungan, drainase, dan pelayanan dasar warga.',
                'year' => 2026,
                'featured' => true,
            ],
            [
                'category' => 'laporan-publik',
                'slug' => 'rekapitulasi-statistik-agregat-penduduk-satriamekar',
                'number' => 'Lap.Stat/2025',
                'title' => 'Laporan Rekapitulasi Statistik Kependudukan Agregat Desa Satriamekar',
                'description' => 'Rekapitulasi data agregat kependudukan bebas informasi pribadi sesuai ketentuan perlindungan data.',
                'year' => 2025,
                'featured' => true,
            ],
            [
                'category' => 'surat-edaran',
                'slug' => 'surat-edaran-kerja-bakti-kebersihan-drainase-2026',
                'number' => 'SE/04/PEMDES/2026',
                'title' => 'Surat Edaran Kebersihan Saluran Air & Kesiapsiagaan Musim Hujan',
                'description' => 'Imbauan resmi kepada seluruh ketua RW dan RT untuk menggerakkan kerja bakti pembersihan saluran lingkungan.',
                'year' => 2026,
                'featured' => false,
            ],
            [
                'category' => 'peta-profil-resmi',
                'slug' => 'dokumen-profil-wilayah-desa-satriamekar-3216052003',
                'number' => 'Profil/32.16.05.2003',
                'title' => 'Profil Wilayah & Batas Administratif Desa Satriamekar (Kode 32.16.05.2003)',
                'description' => 'Dokumen ringkas profil geografis, luas wilayah 4,50 km², serta batas desa di Kecamatan Tambun Utara.',
                'year' => 2026,
                'featured' => true,
            ],
        ];

        foreach ($documents as $doc) {
            $categoryId = $categories[$doc['category']] ?? $categories->first();
            if (! $categoryId) {
                continue;
            }

            $pdfAsset = $this->ensureDemoPdf($doc['slug'], $doc['title'], $doc['number']);

            PublicDocument::query()->updateOrCreate(
                ['slug' => $doc['slug']],
                [
                    'category_id' => $categoryId,
                    'media_asset_id' => $pdfAsset->id,
                    'title' => $doc['title'],
                    'document_number' => $doc['number'],
                    'description' => $doc['description'],
                    'document_year' => $doc['year'],
                    'document_date' => now()->subDays(10)->toDateString(),
                    'visibility' => 'public',
                    'is_featured' => $doc['featured'],
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                    'created_by' => $this->adminId,
                    'reviewed_by' => $this->adminId,
                    'reviewed_at' => $publishedAt,
                ]
            );
        }
    }

    private function seedGalleryAndVideos(Carbon $publishedAt): void
    {
        $albums = [
            [
                'slug' => 'pelayanan-dan-kegiatan-kantor-desa-satriamekar',
                'title' => 'Pelayanan & Aktivitas Kantor Desa Satriamekar',
                'category' => 'Pemerintahan',
                'date' => now()->subDays(6)->toDateString(),
                'location' => 'Kantor Desa Satriamekar, Jl. Raya Pisangan',
                'description' => 'Dokumentasi gedung Kantor Desa, rapat musyawarah desa, dan profil kepemimpinan Desa Satriamekar.',
                'cover' => 'hero-kantor-desa.jpg',
                'photos' => [
                    ['file' => 'hero-kantor-desa.jpg', 'caption' => 'Gedung & Halaman Kantor Pemerintah Desa Satriamekar'],
                    ['file' => 'musyawarah-desa.jpg', 'caption' => 'Forum Musyawarah Desa & Koordinasi Perangkat di Balai Desa'],
                    ['file' => 'portrait-kades.jpg', 'caption' => 'Ilustrasi Kepala Desa (Contoh) Periode 2026 s.d. 2034'],
                ],
            ],
            [
                'slug' => 'gotong-royong-lingkungan-kampung-pisangan',
                'title' => 'Gotong Royong & Kebersihan Lingkungan Kampung Pisangan',
                'category' => 'Kemasyarakatan',
                'date' => now()->subDays(14)->toDateString(),
                'location' => 'Kampung Pisangan RW 001 s.d. RW 004',
                'description' => 'Kegiatan warga membersihkan saluran air, pemeliharaan bantaran sungai, dan pemantauan aliran Kali Bekasi.',
                'cover' => 'gotong-royong.jpg',
                'photos' => [
                    ['file' => 'gotong-royong.jpg', 'caption' => 'Kerja Bakti Pembersihan Saluran Air & Lingkungan'],
                    ['file' => 'gotong-royong-sungai.jpg', 'caption' => 'Kebersamaan Warga Membersihkan Rumput & Lingkungan Sekitar'],
                    ['file' => 'kali-bekasi.jpg', 'caption' => 'Pemantauan Aliran Sungai Kali Bekasi di Wilayah Barat'],
                ],
            ],
            [
                'slug' => 'pemberdayaan-umkm-dan-posyandu-desa',
                'title' => 'Kegiatan Posyandu & Produk UMKM Warga Satriamekar',
                'category' => 'Pemberdayaan',
                'date' => now()->subDays(22)->toDateString(),
                'location' => 'Balai Warga & Kawasan Perumahan Satriamekar',
                'description' => 'Potret kegiatan kesehatan masyarakat Posyandu serta produk unggulan kuliner dan hidroponik warga.',
                'cover' => 'posyandu.jpg',
                'photos' => [
                    ['file' => 'posyandu.jpg', 'caption' => 'Pemeriksaan & Penimbangan Balita oleh Kader Posyandu'],
                    ['file' => 'umkm-kue-bekasi.jpg', 'caption' => 'Produk Kue Akar Kelapa & Rengginang Khas Bekasi'],
                    ['file' => 'hidroponik.jpg', 'caption' => 'Panen Sayuran Pakcoy Hidroponik Warga Satriamekar'],
                ],
            ],
        ];

        foreach ($albums as $albumData) {
            $cover = $this->ensureRealImage(
                filename: $albumData['cover'],
                altText: $albumData['title'],
                caption: 'Galeri Desa Satriamekar',
                fallbackTitle: $albumData['title']
            );

            $album = GalleryAlbum::query()->updateOrCreate(
                ['slug' => $albumData['slug']],
                [
                    'title' => $albumData['title'],
                    'description' => $albumData['description'],
                    'category' => $albumData['category'],
                    'event_date' => $albumData['date'],
                    'location' => $albumData['location'],
                    'cover_media_id' => $cover->id,
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                    'created_by' => $this->adminId,
                ]
            );

            foreach ($albumData['photos'] as $idx => $photo) {
                $photoAsset = $this->ensureRealImage(
                    filename: $photo['file'],
                    altText: $photo['caption'],
                    caption: $albumData['location'],
                    fallbackTitle: $photo['caption']
                );

                GalleryItem::query()->updateOrCreate(
                    [
                        'album_id' => $album->id,
                        'sort_order' => $idx + 1,
                    ],
                    [
                        'media_asset_id' => $photoAsset->id,
                        'caption' => $photo['caption'],
                        'alt_text' => $photo['caption'],
                        'photographer_credit' => 'Dokumentasi Portal Desa',
                    ]
                );
            }
        }

        $videos = [
            [
                'slug' => 'profil-wilayah-dan-pelayanan-desa-satriamekar',
                'title' => 'Profil Wilayah & Arah Keterbukaan Informasi Desa Satriamekar',
                'description' => 'Pengenalan wilayah Kecamatan Tambun Utara, Kampung Pisangan, dan komitmen layanan publik Pemerintah Desa.',
                'external_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'embed_id' => 'aqz-KE-bpKQ',
                'duration' => 195,
                'featured' => true,
                'image' => 'hero-kantor-desa.jpg',
            ],
            [
                'slug' => 'gerakan-kebersihan-lingkungan-dan-drainase-warga',
                'title' => 'Dokumentasi Gotong Royong Saluran Air Kampung Pisangan',
                'description' => 'Dokumentasi kegiatan gotong royong rutin warga dalam menjaga kelancaran drainase lingkungan.',
                'external_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4',
                'embed_id' => 'YE7VzlLtp-4',
                'duration' => 240,
                'featured' => false,
                'image' => 'gotong-royong.jpg',
            ],
            [
                'slug' => 'geliat-umkm-kreatif-tambun-utara-bekasi',
                'title' => 'Geliat Pelaku UMKM & Ketahanan Pangan Warga Satriamekar',
                'description' => 'Liputan usaha kuliner olahan, hidroponik, dan konveksi lokal di Kecamatan Tambun Utara.',
                'external_url' => 'https://www.youtube.com/watch?v=LXb3EKWsInQ',
                'embed_id' => 'LXb3EKWsInQ',
                'duration' => 165,
                'featured' => false,
                'image' => 'umkm-kue-bekasi.jpg',
            ],
        ];

        foreach ($videos as $video) {
            $thumb = $this->ensureRealImage(
                filename: $video['image'],
                altText: $video['title'],
                caption: 'Video Dokumentasi Desa',
                fallbackTitle: $video['title']
            );

            VillageVideo::query()->updateOrCreate(
                ['slug' => $video['slug']],
                [
                    'title' => $video['title'],
                    'description' => $video['description'],
                    'provider' => 'youtube',
                    'external_url' => $video['external_url'],
                    'embed_id' => $video['embed_id'],
                    'thumbnail_media_id' => $thumb->id,
                    'duration_seconds' => $video['duration'],
                    'is_featured' => $video['featured'],
                    'status' => ContentStatus::Published,
                    'published_at' => $publishedAt,
                    'created_by' => $this->adminId,
                ]
            );
        }
    }

    /**
     * Gunakan file foto/logo asli di storage/app/public/uploads/real/ jika tersedia;
     * fallback ke ensureDemoImage() apabila berjalan pada environment terisolasi.
     */
    private function ensureRealImage(
        string $filename,
        string $altText,
        string $caption,
        string $fallbackTitle = 'Desa Satriamekar',
    ): MediaAsset {
        $webpName = pathinfo($filename, PATHINFO_FILENAME).'.webp';
        $webpPath = 'uploads/real/'.$webpName;
        $storagePath = 'uploads/real/'.$filename;
        $disk = Storage::disk('public');

        if ($disk->exists($webpPath)) {
            $filename = $webpName;
            $storagePath = $webpPath;
        }

        if (! $disk->exists($storagePath)) {
            return $this->ensureDemoImage(
                key: 'fallback-'.$filename,
                title: $fallbackTitle,
                subtitle: $caption,
                accentRgb: [27, 75, 117]
            );
        }

        $existing = MediaAsset::query()
            ->where('storage_disk', 'public')
            ->where('storage_path', $storagePath)
            ->first();

        if ($existing) {
            return $existing;
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return MediaAsset::query()->create([
            'original_name' => $filename,
            'stored_name' => $filename,
            'storage_disk' => 'public',
            'storage_path' => $storagePath,
            'mime_type' => $mime,
            'size_bytes' => (int) $disk->size($storagePath),
            'visibility' => 'public',
            'alt_text' => Str::limit($altText, 250, ''),
            'caption' => Str::limit($caption, 250, ''),
            'uploaded_by' => $this->adminId,
        ]);
    }

    /**
     * Buat gambar PNG lokal bersih sesuai palet warna desa (tanpa ketergantungan link eksternal).
     *
     * @param  array{0:int,1:int,2:int}  $accentRgb
     */
    private function ensureDemoImage(string $key, string $title, string $subtitle, array $accentRgb): MediaAsset
    {
        $markerName = 'seed-'.Str::slug($key).'.png';
        $existing = MediaAsset::query()
            ->where('original_name', $markerName)
            ->where('storage_disk', 'public')
            ->first();

        if ($existing && Storage::disk('public')->exists($existing->storage_path)) {
            return $existing;
        }

        $width = 960;
        $height = 540;
        $img = imagecreatetruecolor($width, $height);

        $bgDark = imagecolorallocate($img, 8, 29, 46);      // #081D2E
        $bgMid = imagecolorallocate($img, 15, 47, 72);      // #0F2F48
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $sky = imagecolorallocate($img, 128, 181, 214);     // #80B5D6
        $white = imagecolorallocate($img, 253, 253, 253);   // #FDFDFD

        imagefill($img, 0, 0, $bgDark);
        imagefilledrectangle($img, 0, 0, $width, 320, $bgMid);
        imagefilledrectangle($img, 0, 314, $width, 324, $accent);
        imagefilledrectangle($img, 56, 60, 68, 260, $sky);

        // Tulisan rapi berbasis GD built-in font (bersih & selalu berfungsi di CLI Windows)
        imagestring($img, 5, 92, 72, strtoupper(Str::ascii(Str::limit($subtitle, 48, ''))), $sky);

        $lines = explode("\n", wordwrap(Str::ascii($title), 46, "\n", true));
        $y = 126;
        foreach (array_slice($lines, 0, 3) as $line) {
            imagestring($img, 5, 92, $y, $line, $white);
            $y += 28;
        }

        imagestring($img, 3, 92, 460, 'PEMERINTAH DESA SATRIAMEKAR, KEC. TAMBUN UTARA, KAB. BEKASI', $sky);

        ob_start();
        imagepng($img);
        $pngBinary = (string) ob_get_clean();
        imagedestroy($img);

        $storagePath = 'uploads/seed/'.$markerName;
        Storage::disk('public')->put($storagePath, $pngBinary);

        return MediaAsset::query()->create([
            'original_name' => $markerName,
            'stored_name' => $markerName,
            'storage_disk' => 'public',
            'storage_path' => $storagePath,
            'mime_type' => 'image/png',
            'size_bytes' => strlen($pngBinary),
            'visibility' => 'public',
            'alt_text' => Str::limit($title, 250, ''),
            'caption' => Str::limit($subtitle, 250, ''),
            'uploaded_by' => $this->adminId,
        ]);
    }

    /**
     * Buat dokumen PDF valid minimalis pada disk private agar fitur unduh dokumen bekerja penuh.
     */
    private function ensureDemoPdf(string $slug, string $title, string $docNumber): MediaAsset
    {
        $markerName = 'seed-'.$slug.'.pdf';
        $existing = MediaAsset::query()
            ->where('original_name', $markerName)
            ->where('storage_disk', 'private')
            ->first();

        if ($existing && Storage::disk('private')->exists($existing->storage_path)) {
            return $existing;
        }

        $safeTitle = str_replace(['(', ')', '\\'], '', Str::ascii(Str::limit($title, 70, '')));
        $safeNum = str_replace(['(', ')', '\\'], '', Str::ascii($docNumber));

        $stream = 'BT /F1 14 Tf 50 750 Td (PEMERINTAH DESA SATRIAMEKAR, TAMBUN UTARA, BEKASI) Tj '
            ."0 -28 Td /F1 12 Tf ({$safeTitle}) Tj "
            ."0 -22 Td /F1 10 Tf (Nomor Dokumen: {$safeNum}) Tj "
            .'0 -26 Td (Arsip dokumen resmi informasi publik Pemerintah Desa Satriamekar.) Tj ET';

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj',
            '4 0 obj << /Length '.strlen($stream)." >> stream\n{$stream}\nendstream endobj",
            '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj."\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n"."0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        $storagePath = 'documents/seed/'.$markerName;
        Storage::disk('private')->put($storagePath, $pdf);

        return MediaAsset::query()->create([
            'original_name' => $markerName,
            'stored_name' => $markerName,
            'storage_disk' => 'private',
            'storage_path' => $storagePath,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($pdf),
            'visibility' => 'private',
            'alt_text' => Str::limit($title, 250, ''),
            'caption' => $docNumber,
            'uploaded_by' => $this->adminId,
        ]);
    }
}
