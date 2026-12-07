<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\PpidClassification;
use App\Enums\ServiceGuideCategory;
use App\Models\AdminUser;
use App\Models\PpidInformationItem;
use App\Models\PublicDocument;
use App\Models\PublicServiceGuide;
use Illuminate\Database\Seeder;

class ServiceGuideAndPpidSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = AdminUser::query()->orderBy('id')->value('id');
        $publishedAt = now()->subDays(2);

        $sampleDocId = PublicDocument::publishedPublic()->orderBy('id')->value('id');

        $guides = [
            [
                'slug' => 'surat-pengantar-ktp-elektronik-dan-kartu-keluarga',
                'title' => 'Pengantar Pembuatan / Pembaruan KTP-el & Kartu Keluarga (KK)',
                'category' => ServiceGuideCategory::PopulationAdmin->value,
                'summary' => 'Panduan kelengkapan berkas pengurusan pengantar KTP elektronik baru, hilang/rusak, maupun perubahan elemen data Kartu Keluarga di loket Desa Satriamekar.',
                'requirements_json' => [
                    'Surat Pengantar dari Ketua RT dan Ketua RW setempat.',
                    'Fotokopi Kartu Keluarga (KK) terbaru dan/atau KTP-el lama (jika pembaruan).',
                    'Surat Keterangan Kehilangan dari Kepolisian (khusus kasus KTP-el/KK hilang).',
                    'Dokumen pendukung perubahan data (Akta Nikah / Ijazah / Akta Kelahiran sesuai kebutuhan).',
                ],
                'steps_json' => [
                    'Siapkan Surat Pengantar dari Ketua RT dan RW beserta seluruh fotokopi berkas.',
                    'Datang langsung ke Loket Pelayanan Kantor Desa Satriamekar pada jam operasional.',
                    'Petugas Kasi Pelayanan memeriksa kelengkapan berkas dan menerbitkan surat pengantar ke Kecamatan / Disdukcapil.',
                    'Warga melanjutkan proses perekaman atau penerbitan dokumen kependudukan sesuai jadwal kecamatan/Disdukcapil.',
                ],
                'estimated_duration' => '1 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin–Kamis 08.00–15.00 WIB, Jumat 08.00–11.30 WIB',
                'sort_order' => 1,
            ],
            [
                'slug' => 'surat-keterangan-domisili-warga-dan-tempat-tinggal',
                'title' => 'Surat Keterangan Domisili Warga & Tempat Tinggal',
                'category' => ServiceGuideCategory::DomicileMove->value,
                'summary' => 'Pelayanan surat keterangan domisili untuk keperluan administrasi pekerjaan, perbankan, sekolah, atau pembuktian tempat tinggal di wilayah Desa Satriamekar.',
                'requirements_json' => [
                    'Surat Pengantar asli dari Ketua RT dan Ketua RW sesuai lokasi tempat tinggal.',
                    'Fotokopi KTP-el pemohon yang masih berlaku.',
                    'Fotokopi Kartu Keluarga (KK) atau surat keterangan kontrak/tinggal bagi warga pendatang.',
                ],
                'steps_json' => [
                    'Mintalah surat pengantar domisili dari Ketua RT dan Ketua RW tempat tinggal saat ini.',
                    'Serahkan berkas ke meja pelayanan Kantor Desa Satriamekar untuk verifikasi data wilayah.',
                    'Penandatanganan surat keterangan domisili oleh Sekretaris Desa atau Kepala Desa.',
                    'Pengambilan dokumen asli di loket pelayanan desa.',
                ],
                'estimated_duration' => '1 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin–Kamis 08.00–15.00 WIB, Jumat 08.00–11.30 WIB',
                'sort_order' => 2,
            ],
            [
                'slug' => 'surat-keterangan-usaha-sku-umkm-desa',
                'title' => 'Surat Keterangan Usaha (SKU) untuk Pelaku UMKM',
                'category' => ServiceGuideCategory::BusinessLicense->value,
                'summary' => 'Surat keterangan resmi jenis dan lokasi usaha mikro/kecil di wilayah Desa Satriamekar untuk keperluan NIB OSS, permodalan KUR bank, atau sertifikasi usaha.',
                'requirements_json' => [
                    'Surat Pengantar RT/RW yang mencantumkan jenis usaha dan alamat tempat usaha.',
                    'Fotokopi KTP-el pemilik usaha dan Kartu Keluarga.',
                    'Foto tempat usaha atau produk (1 lembar cetak / ditunjukkan ke petugas).',
                ],
                'steps_json' => [
                    'Lengkapi pengantar RT/RW dengan keterangan jenis usaha yang dijalankan.',
                    'Bawa berkas ke Loket Pelayanan Desa untuk verifikasi lapangan bila diperlukan.',
                    'Penerbitan Surat Keterangan Usaha (SKU) yang ditandatangani pejabat berwenang.',
                ],
                'estimated_duration' => '1–2 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin–Kamis 08.00–15.00 WIB, Jumat 08.00–11.30 WIB',
                'sort_order' => 3,
            ],
            [
                'slug' => 'surat-keterangan-tidak-mampu-sktm-pendidikan-kesehatan',
                'title' => 'Surat Keterangan Tidak Mampu (SKTM) Pendidikan & Kesehatan',
                'category' => ServiceGuideCategory::SocialWelfare->value,
                'summary' => 'Surat keterangan untuk pengajuan keringanan biaya pendidikan sekolah/kampus atau layanan jaminan kesehatan sesuai verifikasi lapangan desa.',
                'requirements_json' => [
                    'Surat Pengantar resmi dari Ketua RT dan RW setempat.',
                    'Fotokopi KTP-el pemohon/orang tua dan Kartu Keluarga.',
                    'Surat permohonan keterangan tujuan penggunaan (misal: sekolah/rumah sakit tujuan).',
                ],
                'steps_json' => [
                    'Minta pengantar RT/RW sesuai kondisi objektif keluarga.',
                    'Serahkan pengantar dan fotokopi KK/KTP ke Kasi Kesejahteraan / Loket Pelayanan Desa.',
                    'Verifikasi singkat oleh petugas dan penandatanganan surat pengantar desa.',
                ],
                'estimated_duration' => '1 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin–Kamis 08.00–15.00 WIB, Jumat 08.00–11.30 WIB',
                'sort_order' => 4,
            ],
            [
                'slug' => 'surat-pengantar-nikah-n1-n4-dan-pindah-datang',
                'title' => 'Pengantar Nikah (Model N1–N4) & Pindah Datang',
                'category' => ServiceGuideCategory::MarriageFamily->value,
                'summary' => 'Kelengkapan dokumen awal pengurusan administrasi pencatatan nikah menuju KUA Kecamatan Tambun Utara.',
                'requirements_json' => [
                    'Surat Pengantar dari Ketua RT dan RW setempat.',
                    'Fotokopi KTP-el & KK calon pengantin serta kedua orang tua.',
                    'Pas foto latar belakang biru ukuran 2x3 (4 lembar) dan 4x6 (2 lembar).',
                    'Fotokopi Akta Kelahiran / Ijazah terakhir serta akta cerai/kematian (bila berstatus pernah menikah).',
                ],
                'steps_json' => [
                    'Kumpulkan pengantar RT/RW dan kelengkapan fotokopi dokumen identitas.',
                    'Ajukan pembuatan formulir model N1–N4 di Loket Pelayanan Kantor Desa Satriamekar.',
                    'Setelah berkas ditandatangani, pemohon mendaftarkan berkas ke KUA Kecamatan Tambun Utara.',
                ],
                'estimated_duration' => '1–2 Hari Kerja',
                'fee_note' => 'Gratis (Rp 0)',
                'service_hours' => 'Senin–Kamis 08.00–15.00 WIB, Jumat 08.00–11.30 WIB',
                'sort_order' => 5,
            ],
        ];

        foreach ($guides as $item) {
            PublicServiceGuide::query()->updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, [
                    'form_document_id' => $sampleDocId,
                    'status' => ContentStatus::Published->value,
                    'published_at' => $publishedAt,
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                ])
            );
        }

        $ppidItems = [
            [
                'slug' => 'ringkasan-apbdes-dan-realisasi-anggaran-tahunan',
                'title' => 'Ringkasan Anggaran Pendapatan dan Belanja Desa (APBDes) & Realisasi',
                'classification' => PpidClassification::Periodic->value,
                'responsible_unit' => 'Sekretaris Desa & Kaur Keuangan',
                'summary' => 'Informasi berkala mengenai sumber pendapatan desa, pagu belanja per bidang, pembiayaan netto, serta capaian realisasi anggaran desa.',
                'document_id' => $sampleDocId,
                'external_url' => '/pembangunan-desa/anggaran',
                'published_year' => 2026,
            ],
            [
                'slug' => 'statistik-kependudukan-agregat-per-periode',
                'title' => 'Data Statistik Kependudukan Agregat Desa Satriamekar',
                'classification' => PpidClassification::Periodic->value,
                'responsible_unit' => 'Kasi Pemerintahan & Operator Data',
                'summary' => 'Publikasi jumlah penduduk agregat, kepala keluarga, distribusi kelompok usia, pendidikan, pekerjaan, dan sebaran dusun tanpa data individu.',
                'document_id' => null,
                'external_url' => '/statistik',
                'published_year' => 2026,
            ],
            [
                'slug' => 'informasi-peringatan-cuaca-dan-tanggap-bencana-lingkungan',
                'title' => 'Imbauan Kesiapsiagaan Bencana, Banjir & Pengumuman Resmi Darurat',
                'classification' => PpidClassification::Immediate->value,
                'responsible_unit' => 'Kasi Pelayanan & Tim Siaga Desa',
                'summary' => 'Kanal informasi serta-merta mengenai curah hujan tinggi, jadwal posko tanggap darurat, dan imbauan keselamatan warga desa.',
                'document_id' => null,
                'external_url' => '/informasi/pengumuman',
                'published_year' => 2026,
            ],
            [
                'slug' => 'peraturan-desa-profil-pemerintahan-dan-struktur-organisasi',
                'title' => 'Peraturan Desa, Susunan Organisasi Perangkat Desa & Panduan Pelayanan',
                'classification' => PpidClassification::Everytime->value,
                'responsible_unit' => 'PPID Pelaksana Desa Satriamekar',
                'summary' => 'Dokumen regulasi desa yang berlaku, profil pejabat pemerintahan desa, daftar aset/dokumen publik terverifikasi, serta panduan syarat pengurusan surat warga.',
                'document_id' => $sampleDocId,
                'external_url' => '/dokumen-publik',
                'published_year' => 2026,
            ],
        ];

        foreach ($ppidItems as $ppid) {
            PpidInformationItem::query()->updateOrCreate(
                ['slug' => $ppid['slug']],
                array_merge($ppid, [
                    'status' => ContentStatus::Published->value,
                    'published_at' => $publishedAt,
                    'created_by' => $adminId,
                ])
            );
        }
    }
}
