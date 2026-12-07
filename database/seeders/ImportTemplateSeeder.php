<?php

namespace Database\Seeders;

use App\Enums\ImportDatasetKey;
use App\Models\ImportTemplate;
use Illuminate\Database\Seeder;

class ImportTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ImportDatasetKey::DemographicSnapshots->value => [
                'columns' => [
                    'tahun' => ['required' => true, 'label' => 'Tahun Data (contoh: 2026)'],
                    'periode' => ['required' => true, 'label' => 'Kunci Periode (contoh: semester_1)'],
                    'tanggal_data' => ['required' => true, 'label' => 'Tanggal Data (YYYY-MM-DD)'],
                    'total_penduduk' => ['required' => false, 'label' => 'Total Penduduk Agregat'],
                    'laki_laki' => ['required' => false, 'label' => 'Jumlah Laki-laki'],
                    'perempuan' => ['required' => false, 'label' => 'Jumlah Perempuan'],
                    'jumlah_kk' => ['required' => false, 'label' => 'Jumlah Kepala Keluarga'],
                    'sumber' => ['required' => true, 'label' => 'Sumber Data Resmi'],
                    'catatan_indikator' => ['required' => false, 'label' => 'Catatan Indikator (Opsional)'],
                ],
                'sample_row' => ['2026', 'semester_1', '2026-06-30', '12500', '6300', '6200', '3850', 'Profil Kependudukan Desa Semester I 2026', 'Data agregat resmi desa'],
            ],
            ImportDatasetKey::DemographicBreakdowns->value => [
                'columns' => [
                    'tahun' => ['required' => true, 'label' => 'Tahun Snapshot'],
                    'periode' => ['required' => true, 'label' => 'Kunci Periode Snapshot'],
                    'dimensi' => ['required' => true, 'label' => 'Dimensi (age_group / education / occupation / region)'],
                    'kategori' => ['required' => true, 'label' => 'Nama Kelompok / Kategori'],
                    'kode_wilayah' => ['required' => false, 'label' => 'Kode Unit Wilayah (khusus dimensi region)'],
                    'jumlah' => ['required' => true, 'label' => 'Jumlah Penduduk Agregat'],
                    'urutan' => ['required' => false, 'label' => 'Urutan Tampil'],
                ],
                'sample_row' => ['2026', 'semester_1', 'age_group', '0-14 Tahun', '', '3100', '1'],
            ],
            ImportDatasetKey::AdministrativeUnits->value => [
                'columns' => [
                    'jenis_wilayah' => ['required' => true, 'label' => 'Jenis Wilayah (DUSUN / RW / RT)'],
                    'kode' => ['required' => true, 'label' => 'Kode Unit Unik'],
                    'nama' => ['required' => true, 'label' => 'Nama Wilayah'],
                    'kode_induk' => ['required' => false, 'label' => 'Kode Induk (Wajib untuk RW/RT)'],
                    'nama_kepala_wilayah' => ['required' => false, 'label' => 'Nama Kepala Wilayah (Opsional)'],
                    'publikasikan_nama_kepala' => ['required' => false, 'label' => 'Izin Publikasi Nama (ya/tidak)'],
                    'urutan' => ['required' => false, 'label' => 'Urutan Tampil'],
                ],
                'sample_row' => ['DUSUN', 'DSN-01', 'Dusun I', '', '', 'tidak', '1'],
            ],
            ImportDatasetKey::VillageOfficials->value => [
                'columns' => [
                    'nama' => ['required' => true, 'label' => 'Nama Lengkap & Gelar'],
                    'kode_jabatan' => ['required' => true, 'label' => 'Kode Jabatan Organisasi'],
                    'periode_mulai' => ['required' => false, 'label' => 'Tanggal Mulai (YYYY-MM-DD)'],
                    'periode_selesai' => ['required' => false, 'label' => 'Tanggal Selesai (YYYY-MM-DD)'],
                    'urutan_tampil' => ['required' => false, 'label' => 'Urutan Tampil'],
                ],
                'sample_row' => ['H. Ahmad Suryadi', 'KADES', '2024-01-01', '2030-01-01', '1'],
            ],
            ImportDatasetKey::BusinessProfiles->value => [
                'columns' => [
                    'kode_usaha' => ['required' => false, 'label' => 'Kode Usaha Unik (Opsional)'],
                    'nama_usaha' => ['required' => true, 'label' => 'Nama Usaha / UMKM'],
                    'kategori' => ['required' => true, 'label' => 'Nama Kategori Usaha'],
                    'deskripsi' => ['required' => false, 'label' => 'Deskripsi Singkat Usaha'],
                    'nama_pemilik' => ['required' => true, 'label' => 'Nama Pemilik (Tampilan)'],
                    'kode_dusun' => ['required' => true, 'label' => 'Kode Dusun/Wilayah'],
                    'kontak_bisnis' => ['required' => false, 'label' => 'No. WhatsApp/Telepon Bisnis'],
                    'izin_kontak_publik' => ['required' => true, 'label' => 'Persetujuan Publikasi Kontak (ya/tidak)'],
                    'catatan_izin' => ['required' => false, 'label' => 'Catatan Bukti Persetujuan'],
                ],
                'sample_row' => ['UMKM-001', 'Keripik Singkong Mekar Sari', 'Kuliner & Makanan Olahan', 'Olahan singkong lokal renyah.', 'Ibu Sari', 'DSN-01', '081200001111', 'ya', 'Surat pernyataan UMKM 2026'],
            ],
            ImportDatasetKey::BusinessProducts->value => [
                'columns' => [
                    'kode_atau_nama_usaha' => ['required' => true, 'label' => 'Kode Usaha atau Nama Usaha Induk'],
                    'nama_produk' => ['required' => true, 'label' => 'Nama Produk Lokal'],
                    'deskripsi' => ['required' => false, 'label' => 'Deskripsi Produk'],
                    'kemasan' => ['required' => false, 'label' => 'Info Kemasan / Berat'],
                    'sertifikasi' => ['required' => false, 'label' => 'Sertifikasi (PIRT / Halal)'],
                    'harga_label' => ['required' => false, 'label' => 'Label Harga (Teks, contoh: Rp 15.000)'],
                    'unggulan' => ['required' => false, 'label' => 'Produk Unggulan (ya/tidak)'],
                ],
                'sample_row' => ['UMKM-001', 'Keripik Singkong Balado 250g', 'Varian pedas manis kemasan standing pouch.', '250 gram', 'PIRT & Halal', 'Rp 15.000', 'ya'],
            ],
            ImportDatasetKey::VillagePotentials->value => [
                'columns' => [
                    'nama' => ['required' => true, 'label' => 'Judul Potensi Desa'],
                    'kategori' => ['required' => true, 'label' => 'Kategori Potensi'],
                    'deskripsi' => ['required' => true, 'label' => 'Deskripsi Potensi'],
                    'lokasi' => ['required' => false, 'label' => 'Lokasi / Dusun'],
                    'sumber' => ['required' => true, 'label' => 'Catatan Sumber Data'],
                    'unggulan' => ['required' => false, 'label' => 'Sorotan Unggulan (ya/tidak)'],
                ],
                'sample_row' => ['Sentra Pertanian Padi Organik', 'Pertanian & Perkebunan', 'Kawasan persawahan produktif warga.', 'Dusun II', 'Profil Potensi Desa 2026', 'ya'],
            ],
        ];

        foreach ($definitions as $datasetKey => $schema) {
            $preset = array_combine(array_keys($schema['columns']), array_keys($schema['columns']));

            ImportTemplate::query()->updateOrCreate(
                ['dataset_key' => $datasetKey, 'template_version' => '1.0'],
                [
                    'schema_json' => $schema,
                    'mapping_preset_json' => $preset,
                    'is_active' => true,
                ]
            );
        }
    }
}
