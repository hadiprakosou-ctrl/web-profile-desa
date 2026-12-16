<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'admin';

        $permissions = [
            // Profil & Kelembagaan
            'village_profile.manage' => 'Mengelola identitas, kontak, jam operasional, dan peta kantor desa',
            'greetings.manage' => 'Menyusun dan mengubah Sambutan Kepala Desa',
            'greetings.publish' => 'Menyetujui, menerbitkan, dan mengarsipkan Sambutan Kepala Desa',
            'officials.manage' => 'Mengelola struktur jabatan dan profil perangkat desa',
            'regions.manage' => 'Mengelola batas wilayah dan pembagian Dusun/RW/RT',

            // Berita & Informasi
            'news.view' => 'Melihat daftar berita desa',
            'news.create' => 'Membuat draf berita desa',
            'news.update' => 'Mengubah berita desa',
            'news.review' => 'Memeriksa pengajuan berita desa',
            'news.publish' => 'Menerbitkan berita desa',
            'news.archive' => 'Mengarsipkan berita desa',
            'announcements.manage' => 'Mengelola pengumuman resmi',
            'announcements.publish' => 'Menerbitkan pengumuman resmi',
            'events.manage' => 'Mengelola agenda kegiatan desa',

            // Statistik Agregat
            'statistics.view' => 'Melihat data statistik agregat',
            'statistics.create' => 'Membuat snapshot statistik agregat',
            'statistics.update' => 'Mengubah snapshot statistik agregat',
            'statistics.review' => 'Memeriksa statistik agregat',
            'statistics.publish' => 'Menerbitkan statistik agregat',

            // Transparansi Anggaran (APBDes)
            'budgets.view' => 'Melihat laporan APBDes dan penggunaan anggaran',
            'budgets.create' => 'Membuat rancangan laporan APBDes',
            'budgets.update' => 'Mengubah rincian dan realisasi anggaran desa',
            'budgets.review' => 'Memeriksa laporan APBDes sebelum publikasi',
            'budgets.publish' => 'Menerbitkan laporan APBDes ke halaman publik',

            // Monitoring Realisasi Pembangunan (Opsional di luar Phase 1)
            'works.view' => 'Melihat daftar kegiatan dan realisasi pembangunan desa',
            'works.create' => 'Membuat catatan proyek dan progres pembangunan',
            'works.update' => 'Memperbarui progres fisik dan serapan kegiatan pembangunan',
            'works.review' => 'Memeriksa laporan realisasi pembangunan sebelum publikasi',
            'works.publish' => 'Menerbitkan monitoring realisasi pembangunan ke halaman publik',

            // Potensi & UMKM
            'potential.manage' => 'Mengelola potensi desa',
            'umkm.manage' => 'Mengelola direktori UMKM dan produk lokal',
            'umkm.publish' => 'Menerbitkan profil UMKM',

            // Galeri & Media
            'gallery.manage' => 'Mengelola album dan foto galeri',
            'videos.manage' => 'Mengelola tautan video desa',
            'media.upload' => 'Mengunggah berkas gambar/media',
            'media.delete' => 'Menghapus media yang tidak direferensikan',

            // Dokumen Publik
            'documents.view' => 'Melihat daftar dokumen publik',
            'documents.upload' => 'Mengunggah dokumen ke private storage',
            'documents.review' => 'Memeriksa klasifikasi dokumen publik',
            'documents.publish' => 'Menerbitkan dokumen publik',
            'documents.archive' => 'Mengarsipkan dokumen publik',

            // Impor Data
            'imports.view' => 'Melihat riwayat batch impor',
            'imports.create' => 'Mengunggah file impor Excel/CSV',
            'imports.preview' => 'Melakukan mapping dan preview staging impor',
            'imports.commit' => 'Menjalankan commit impor ke database',
            'imports.rollback' => 'Melakukan rollback terkendali pada batch impor',

            // Administrasi Sistem
            'users.manage' => 'Mengelola akun admin internal',
            'roles.manage' => 'Mengelola peran (role) RBAC',
            'permissions.manage' => 'Mengelola matriks izin (permission)',
            'settings.manage' => 'Mengelola pengaturan global dan saklar modul',
            'audit_logs.view' => 'Menelusuri audit log sistem',

            // Kontak (Opsional)
            'contact_messages.view' => 'Melihat pesan kontak masuk',
            'contact_messages.manage' => 'Mengelola status tindak lanjut pesan kontak',

            // Panduan Layanan Administrasi & Portal PPID (Tanpa NIK)
            'services.view' => 'Melihat panduan syarat layanan surat dan daftar PPID desa',
            'services.manage' => 'Mengelola panduan syarat layanan surat dan daftar informasi PPID',
            'services.publish' => 'Menerbitkan panduan layanan surat dan daftar PPID ke publik',

            // Pengajuan Surat Online Warga (12 Jenis Surat)
            'letters.view' => 'Melihat antrean pengajuan surat warga dan riwayat statusnya',
            'letters.verify' => 'Memeriksa kelengkapan berkas syarat dan meminta revisi pemohon',
            'letters.approve' => 'Menyetujui penerbitan nomor surat, mencetak, dan menyelesaikan pengajuan',
            'letters.templates' => 'Mengelola master jenis surat, syarat, dan template isi surat resmi',

            // Layanan Pengaduan & Aspirasi Masyarakat
            'complaints.view' => 'Melihat pengaduan masyarakat yang masuk',
            'complaints.manage' => 'Memverifikasi, menindaklanjuti, dan memberi tanggapan pengaduan warga',
            'complaints.publish' => 'Menerbitkan ringkasan penanganan pengaduan teranonim ke portal publik',
        ];

        foreach ($permissions as $name => $description) {
            Permission::query()->updateOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                ['description' => $description]
            );
        }

        $roleDefinitions = [
            'Super Admin' => [
                'description' => 'Penanggung jawab teknis dan administratif tertinggi seluruh modul sistem.',
                'permissions' => array_keys($permissions),
            ],
            'Admin Desa' => [
                'description' => 'Mengelola profil, sambutan, informasi desa, potensi, UMKM, galeri, dan dokumen.',
                'permissions' => [
                    'village_profile.manage',
                    'greetings.manage',
                    'officials.manage',
                    'regions.manage',
                    'news.view', 'news.create', 'news.update',
                    'announcements.manage', 'events.manage',
                    'budgets.view', 'budgets.create', 'budgets.update',
                    'works.view', 'works.create', 'works.update',
                    'potential.manage', 'umkm.manage',
                    'gallery.manage', 'videos.manage', 'media.upload',
                    'documents.view', 'documents.upload',
                    'contact_messages.view', 'contact_messages.manage',
                    'services.view', 'services.manage',
                    'letters.view', 'letters.verify', 'letters.approve',
                    'complaints.view', 'complaints.manage',
                ],
            ],
            'Editor' => [
                'description' => 'Memeriksa akurasi, kepatuhan privasi, menerbitkan, dan mengarsipkan konten.',
                'permissions' => [
                    'greetings.manage', 'greetings.publish',
                    'news.view', 'news.review', 'news.publish', 'news.archive',
                    'announcements.manage', 'announcements.publish',
                    'statistics.view', 'statistics.review', 'statistics.publish',
                    'budgets.view', 'budgets.review', 'budgets.publish',
                    'works.view', 'works.review', 'works.publish',
                    'umkm.manage', 'umkm.publish',
                    'documents.view', 'documents.review', 'documents.publish', 'documents.archive',
                    'services.view', 'services.manage', 'services.publish',
                    'letters.view', 'letters.verify', 'letters.approve', 'letters.templates',
                    'complaints.view', 'complaints.manage', 'complaints.publish',
                ],
            ],
            'Operator Data' => [
                'description' => 'Menyiapkan dan memvalidasi impor Excel/CSV untuk dataset publik yang disetujui.',
                'permissions' => [
                    'regions.manage',
                    'statistics.view', 'statistics.create', 'statistics.update',
                    'budgets.view', 'budgets.create', 'budgets.update',
                    'works.view', 'works.create', 'works.update',
                    'potential.manage', 'umkm.manage',
                    'imports.view', 'imports.create', 'imports.preview', 'imports.commit',
                    'letters.view', 'letters.verify',
                    'complaints.view',
                ],
            ],
        ];

        foreach ($roleDefinitions as $roleName => $definition) {
            $role = Role::query()->updateOrCreate(
                ['name' => $roleName, 'guard_name' => $guard],
                ['description' => $definition['description']]
            );

            $role->syncPermissions($definition['permissions']);
        }
    }
}
