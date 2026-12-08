# Website Resmi Pemerintah Desa Satria Mekar

Website publik dan dashboard pengelolaan konten Phase 1 untuk portal pemerintah desa. Aplikasi dibangun menggunakan Laravel 13, PHP 8.3+, MySQL/MariaDB (serta SQLite untuk pengembangan/pengujian lokal), Blade, Tailwind CSS 4, Alpine.js, dan Vite.

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi Laravel, `fileinfo`, `mbstring`, `pdo_mysql`, dan `zip`.
- Composer 2, Node.js 20+, dan npm.
- MySQL/MariaDB (atau SQLite untuk pengembangan lokal).
- SMTP aktif untuk pengiriman tautan reset password admin.
- Kunci Cloudflare Turnstile bila formulir pesan kontak publik diaktifkan.

## Menjalankan Secara Lokal

1. Pasang dependensi PHP dan JavaScript:

   ```bash
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env`, atur koneksi database serta kredensial admin awal, lalu buat application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Sebelum menjalankan seeder pada environment baru, isi minimal `INITIAL_SUPERADMIN_PASSWORD` di `.env`. Jika ingin ikut membuat akun demo untuk role lain di environment `local`, isi juga `DEMO_ADMIN_DESA_PASSWORD`, `DEMO_EDITOR_PASSWORD`, dan `DEMO_OPERATOR_DATA_PASSWORD`.

3. Siapkan database kosong dan jalankan migrasi serta seeder inti:

   ```bash
   php artisan migrate --seed
   ```

   > **Catatan data contoh/simulasi:** Seeder opsional (`SatriaMekarReferenceSeeder` dan `SatriaMekarFullDemoSeeder`) hanya memuat data placeholder fiktif untuk demo dan portofolio. Jangan gunakan data simulasi sebagai konten resmi produksi; lengkapi data terverifikasi langsung melalui dashboard `/admin`.

4. Bangun aset front-end dan jalankan server lokal:

   ```bash
   npm run build
   php artisan serve
   ```

   Untuk pengembangan front-end dengan hot reload Vite, jalankan `npm run dev` di terminal terpisah.

## Akun Admin & Keamanan Akses

- Tidak ada pendaftaran akun warga maupun admin secara terbuka; seluruh akun dikelola oleh `Super Admin` melalui `/admin`.
- [AdminUserSeeder.php](database/seeders/AdminUserSeeder.php) membaca `INITIAL_SUPERADMIN_USERNAME`, `INITIAL_SUPERADMIN_EMAIL`, dan `INITIAL_SUPERADMIN_PASSWORD` dari `.env` tanpa menyimpan password bawaan di repositori.
- [DemoRoleAccountsSeeder.php](database/seeders/DemoRoleAccountsSeeder.php) hanya berjalan saat `APP_ENV=local` dan hanya membuat akun demo (`admin_desa_demo`, `editor_demo`, `operator_data_demo`) jika variabel password masing-masing diisi di `.env`.

## Konfigurasi Penting

- `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`: konfigurasi lingkungan, mode debug, URL resmi, dan kunci aplikasi.
- `DB_*`: koneksi database.
- `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE`: pengelolaan sesi (`SESSION_SECURE_COOKIE=true` wajib pada production HTTPS).
- `MAIL_*`: layanan email untuk tautan reset password admin.
- `SEO_ALLOW_INDEXING`: pertahankan `false` di lokal/staging; ubah ke `true` hanya pada domain production resmi.
- `STATISTICS_SMALL_CELL_THRESHOLD`: ambang minimum rincian statistik publik (default `5`) untuk perlindungan privasi agregat.
- `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY`: diperlukan keduanya sebelum mengaktifkan formulir kontak.
- `IMPORT_MAX_FILE_KB`, `IMPORT_MAX_ROWS`, `IMPORT_CHUNK_SIZE`: batas ukuran dan jumlah baris impor spreadsheet.

## Fitur Utama

- Portal publik Phase 1: Beranda, Profil Desa, Informasi Desa (Berita, Pengumuman, Agenda), Statistik Agregat, Potensi & Direktori UMKM, Galeri Foto & Video, Dokumen Publik, Kontak, dan Pencarian Lintas Modul.
- Modul tambahan opsional (nonaktif default sesuai cakupan inti Phase 1, dapat diaktifkan lewat **Pengaturan Website** di `/admin`): Portal Pembangunan, Transparansi APBDes, Panduan Layanan Surat, dan Portal PPID.
- Dashboard Admin dengan RBAC (`Super Admin`, `Admin Desa`, `Editor`, `Operator Data`), alur review konten, audit log, dan manajemen pengguna.
- Impor `.xlsx`/`.csv` melalui staging, pemetaan kolom, pratinjau validasi, commit, dan rollback terkendali, dengan penolakan kolom data pribadi (`NIK`/`KK`).
- Penyimpanan dokumen privat di luar webroot yang disajikan melalui controller tervalidasi.

## Dokumentasi Proyek

- [Deskripsi Lengkap Proyek](docs/deskripsi-proyek.md)
- [Product Requirements Document (PRD v1.3)](docs/prd-v1.3.md)
- [Spesifikasi UI/UX](docs/ui-ux-spec.md)
- [ERD dan Data Dictionary Phase 1](docs/erd-dan-data-dictionary-phase-1.md)
- [Checklist Validasi & Inventarisasi Data](docs/subfase-1-1-checklist-dan-inventaris-data.md)
- [Panduan Admin & SOP Impor Excel/CSV](docs/panduan-admin-dan-impor-phase-1.md)
- [Checklist UAT & Serah Terima](docs/checklist-uat-dan-serah-terima-phase-1.md)
- [Panduan Deployment, Backup, Restore, & QA](docs/panduan-operasional-deployment-dan-backup-phase-1.md)

## Pengujian & Pemeriksaan Kualitas

```bash
vendor/bin/pint --test
npm run build
php artisan test
```

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](LICENSE).
