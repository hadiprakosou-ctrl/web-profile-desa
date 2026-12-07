<?php

namespace Database\Seeders;

use App\Enums\AdministrativeUnitType;
use App\Enums\ContentStatus;
use App\Enums\VillageWorkStatus;
use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\BudgetReport;
use App\Models\MediaAsset;
use App\Models\VillageWork;
use App\Models\VillageWorkUpdate;
use Illuminate\Database\Seeder;

class DevelopmentMonitoringSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = AdminUser::query()->orderBy('id')->value('id');
        $report2026 = BudgetReport::query()->where('fiscal_year', 2026)->first();
        $report2025 = BudgetReport::query()->where('fiscal_year', 2025)->first();

        $dusun1 = AdministrativeUnit::query()
            ->where('unit_type', AdministrativeUnitType::Dusun->value)
            ->orderBy('sort_order')
            ->first();
        $dusun2 = AdministrativeUnit::query()
            ->where('unit_type', AdministrativeUnitType::Dusun->value)
            ->orderBy('sort_order')
            ->skip(1)
            ->first() ?? $dusun1;

        $mediaByPath = fn (string $filename): ?int => MediaAsset::query()
            ->where('storage_disk', 'public')
            ->where('storage_path', 'uploads/real/'.$filename)
            ->value('id');

        $works = [
            [
                'slug' => 'normalisasi-drainase-dan-tanggul-kampung-pisangan-2026',
                'fiscal_year' => 2026,
                'budget_report_id' => $report2026?->id,
                'administrative_unit_id' => $dusun1?->id,
                'title' => 'Normalisasi Saluran Drainase & Tanggul Kampung Pisangan',
                'sector' => 'Pelaksanaan Pembangunan Desa',
                'location_note' => 'Koridor Jalan Utama Kampung Pisangan RW 01–RW 02',
                'executor_name' => 'TPK Desa Satriamekar',
                'funding_source' => 'Dana Desa (DD)',
                'budget_amount' => 385_000_000,
                'realized_amount' => 381_400_000,
                'physical_progress_pct' => 100,
                'work_status' => VillageWorkStatus::Completed->value,
                'start_date' => '2026-02-10',
                'target_end_date' => '2026-04-30',
                'completed_date' => '2026-04-26',
                'description' => '<p>Pekerjaan pengerukan sedimen, perkuatan dinding pasangan batu, serta pembersihan gorong-gorong sepanjang 650 meter untuk mengurangi genangan saat curah hujan tinggi.</p>',
                'before_media_id' => $mediaByPath('kali-bekasi.webp'),
                'after_media_id' => $mediaByPath('gotong-royong-sungai.webp'),
                'updates' => [
                    ['date' => '2026-02-18', 'pct' => 25, 'spent' => 95_000_000, 'summary' => 'Pembersihan semak bantaran & pengukuran elevasi saluran bersama warga dan TPK.'],
                    ['date' => '2026-03-20', 'pct' => 65, 'spent' => 248_000_000, 'summary' => 'Pemasangan pasangan batu kali dan penataan gorong-gorong persimpangan RW 02.'],
                    ['date' => '2026-04-26', 'pct' => 100, 'spent' => 381_400_000, 'summary' => 'Pekerjaan fisik rampung 100% dan serah terima hasil pekerjaan kepada pemerintah desa.'],
                ],
            ],
            [
                'slug' => 'peningkatan-jalan-lingkungan-cor-beton-rw-03-2026',
                'fiscal_year' => 2026,
                'budget_report_id' => $report2026?->id,
                'administrative_unit_id' => $dusun2?->id,
                'title' => 'Peningkatan Jalan Lingkungan Rabat Beton Gang Melati RW 03',
                'sector' => 'Pelaksanaan Pembangunan Desa',
                'location_note' => 'RT 04 & RT 05 RW 03, Dusun II',
                'executor_name' => 'TPK Infrastruktur RW 03',
                'funding_source' => 'Dana Desa (DD)',
                'budget_amount' => 295_000_000,
                'realized_amount' => 218_500_000,
                'physical_progress_pct' => 75,
                'work_status' => VillageWorkStatus::Ongoing->value,
                'start_date' => '2026-04-05',
                'target_end_date' => '2026-06-25',
                'completed_date' => null,
                'description' => '<p>Pengecoran rabat beton jalan lingkungan sepanjang 420 meter (lebar 3 meter, ketebalan K-250) guna memperlancar akses warga, pelajar, dan distribusi pelaku UMKM lokal.</p>',
                'before_media_id' => $mediaByPath('gotong-royong.webp'),
                'after_media_id' => $mediaByPath('hero-kantor-desa.webp'),
                'updates' => [
                    ['date' => '2026-04-14', 'pct' => 30, 'spent' => 88_000_000, 'summary' => 'Penyiapan badan jalan, pemadatan sirtu, dan pemasangan bekisting tahap 1.'],
                    ['date' => '2026-05-12', 'pct' => 75, 'spent' => 218_500_000, 'summary' => 'Pengecoran ruas sepanjang 315 meter selesai; sisa 105 meter dalam tahap perataan.'],
                ],
            ],
            [
                'slug' => 'pemberdayaan-umkm-kemasan-dan-pemasaran-digital-2026',
                'fiscal_year' => 2026,
                'budget_report_id' => $report2026?->id,
                'administrative_unit_id' => $dusun1?->id,
                'title' => 'Pendampingan Kemasan Standar PIRT & Pemasaran Digital UMKM',
                'sector' => 'Pemberdayaan Masyarakat',
                'location_note' => 'Balai Pertemuan Desa Satriamekar',
                'executor_name' => 'Kasi Kesejahteraan & Karang Taruna',
                'funding_source' => 'Alokasi Dana Desa (ADD)',
                'budget_amount' => 85_000_000,
                'realized_amount' => 42_500_000,
                'physical_progress_pct' => 50,
                'work_status' => VillageWorkStatus::Ongoing->value,
                'start_date' => '2026-03-15',
                'target_end_date' => '2026-07-30',
                'completed_date' => null,
                'description' => '<p>Pelatihan manajemen usaha, pendampingan pengurusan nomor PIRT/Halal, serta bantuan cetakan kemasan ramah pangan bagi 35 pelaku UMKM desa.</p>',
                'before_media_id' => $mediaByPath('musyawarah-desa.webp'),
                'after_media_id' => $mediaByPath('umkm-kue-bekasi.webp'),
                'updates' => [
                    ['date' => '2026-03-28', 'pct' => 50, 'spent' => 42_500_000, 'summary' => 'Pelatihan gelombang I (20 UMKM) dan pendataan pengajuan sertifikasi PIRT selesai.'],
                ],
            ],
            [
                'slug' => 'revitalisasi-posyandu-dan-pojok-baca-anak-2025',
                'fiscal_year' => 2025,
                'budget_report_id' => $report2025?->id,
                'administrative_unit_id' => $dusun2?->id,
                'title' => 'Revitalisasi Posyandu Terintegrasi & Pojok Literasi Anak TA 2025',
                'sector' => 'Pembinaan Kemasyarakatan',
                'location_note' => 'Kampung Pisangan RT 02 RW 01',
                'executor_name' => 'TPK Desa & Kader Posyandu Melati',
                'funding_source' => 'Dana Desa (DD) & PADes',
                'budget_amount' => 165_000_000,
                'realized_amount' => 163_200_000,
                'physical_progress_pct' => 100,
                'work_status' => VillageWorkStatus::Completed->value,
                'start_date' => '2025-05-05',
                'target_end_date' => '2025-08-15',
                'completed_date' => '2025-08-10',
                'description' => '<p>Perbaikan ruang tunggu ibu dan balita, pengadaan timbangan digital standar Kemenkes, serta pengisian 450 buku bacaan anak.</p>',
                'before_media_id' => $mediaByPath('literasi-sd.webp'),
                'after_media_id' => $mediaByPath('posyandu.webp'),
                'updates' => [
                    ['date' => '2025-08-10', 'pct' => 100, 'spent' => 163_200_000, 'summary' => 'Bangunan dan sarana kesehatan balita selesai 100% serta aktif digunakan warga.'],
                ],
            ],
        ];

        $publishedAt = now()->subDays(2);

        foreach ($works as $item) {
            $work = VillageWork::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'fiscal_year' => $item['fiscal_year'],
                    'budget_report_id' => $item['budget_report_id'],
                    'administrative_unit_id' => $item['administrative_unit_id'],
                    'title' => $item['title'],
                    'sector' => $item['sector'],
                    'location_note' => $item['location_note'],
                    'executor_name' => $item['executor_name'],
                    'funding_source' => $item['funding_source'],
                    'budget_amount' => $item['budget_amount'],
                    'realized_amount' => $item['realized_amount'],
                    'physical_progress_pct' => $item['physical_progress_pct'],
                    'work_status' => $item['work_status'],
                    'start_date' => $item['start_date'],
                    'target_end_date' => $item['target_end_date'],
                    'completed_date' => $item['completed_date'],
                    'description' => $item['description'],
                    'before_media_id' => $item['before_media_id'],
                    'after_media_id' => $item['after_media_id'],
                    'status' => ContentStatus::Published->value,
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                    'reviewed_at' => $publishedAt,
                    'published_at' => $publishedAt,
                ]
            );

            foreach ($item['updates'] as $upd) {
                VillageWorkUpdate::query()->updateOrCreate(
                    [
                        'village_work_id' => $work->id,
                        'report_date' => $upd['date'],
                        'summary' => $upd['summary'],
                    ],
                    [
                        'progress_pct' => $upd['pct'],
                        'spent_amount' => $upd['spent'],
                        'recorded_by' => $adminId,
                    ]
                );
            }
        }
    }
}
