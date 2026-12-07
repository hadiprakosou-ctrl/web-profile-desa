# Panduan Operasional, Deployment, Backup/Restore, & QA Phase 1
**Proyek:** Website Resmi Pemerintah Desa Satria Mekar (Phase 1)  
**Acuan:** [prd-v1.3.md](prd-v1.3.md) (PRD v1.3) & [ui-ux-spec.md](ui-ux-spec.md)  
**Dokumen Terkait:**
- [Panduan Operasional Admin & SOP Impor Excel/CSV](panduan-admin-dan-impor-phase-1.md)
- [Checklist UAT & Berita Acara Serah Terima Phase 1](checklist-uat-dan-serah-terima-phase-1.md)

---

## 1. Checklist Konfigurasi Production (HTTPS & Environment)

Sebelum peluncuran pada domain resmi desa (`.desa.id`), pastikan seluruh variabel `.env` berikut terpasang:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://satriamekar.desa.id`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- `SESSION_SAME_SITE=lax`
- `TRUSTED_PROXIES` *(isi `*` atau daftar IP reverse proxy Nginx/Cloudflare agar header HTTPS `X-Forwarded-Proto` terbaca valid untuk HSTS & `upgrade-insecure-requests`)*
- `SEO_ALLOW_INDEXING=true` *(tetap `false` pada lingkungan `staging`)*
- `INITIAL_SUPERADMIN_USERNAME`, `INITIAL_SUPERADMIN_EMAIL`, dan password unik untuk seeding awal wajib dipasang sebelum menjalankan seeder. Production seeder berhenti jika password belum ditentukan.
- `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY` harus dipasang bila formulir pesan kontak akan diaktifkan.
- `STATISTICS_SMALL_CELL_THRESHOLD` default `5`; jangan turunkan tanpa persetujuan penanggung jawab privasi/statistik.
- Selesaikan serta sahkan checklist inventarisasi data resmi sebelum mengaktifkan indexing dan meluncurkan domain publik.

### Optimasi Produksi & Web Server
1. Jalankan migrasi & seeder baku:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan portal:security-check --strict
   ```
2. Pastikan konfigurasi Nginx/Apache **menutup eksekusi PHP** pada direktori `public/storage/uploads` dan memastikan `storage/app/private` **tidak dapat diakses langsung lewat URL** (hanya dilayani melalui `DocumentController@download`).
3. Terapkan sertifikat SSL/TLS (HTTPS wajib). Aplikasi otomatis mengirim header hardening melalui `PublicSecurityHeaders` & `AdminSecurityHeaders` (`Content-Security-Policy` dengan *per-request nonce* di `script-src`, `Cross-Origin-Opener-Policy: same-origin`, `Cross-Origin-Resource-Policy: same-origin`, `Permissions-Policy`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Strict-Transport-Security` saat HTTPS production, dan `Cache-Control: no-store` pada panel admin).
4. Pastikan route aplikasi `/robots.txt` dapat diakses dan merujuk ke `/sitemap.xml`; jangan menaruh file statis `public/robots.txt` yang menimpa route tersebut.

---

## 2. Prosedur Backup Terjadwal & Restore Drill

### 2.1 Jadwal Backup Wajib & Perintah Bawaan Aplikasi (PRD Bab 11.6)
- **Database (`desa_satria_mekar` / SQLite) + Media Publik & Dokumen Privat (`storage/app/public` & `storage/app/private`):**
  - Jalankan backup terpadu melalui perintah Artisan:
    ```bash
    php artisan portal:backup --retention=14
    ```
    Perintah ini menghasilkan arsip `.zip` di `storage/app/backups/` berisi dump database (`VACUUM INTO` untuk SQLite atau `mysqldump --single-transaction` untuk MySQL/MariaDB), seluruh file `storage/app/public` dan `storage/app/private`, serta `manifest.json` dengan checksum **SHA-256**.
  - Pada server Linux/VPS, gunakan skrip cron `docs/scripts/backup.sh` (harian pukul `02:00 WIB`) dengan variabel opsional `OFFSITE_BACKUP_DIR` agar salinan otomatis disinkronkan ke lokasi terpisah:
    ```bash
    0 2 * * * OFFSITE_BACKUP_DIR=/mnt/offsite-backup /var/www/webdesa/docs/scripts/backup.sh >> /var/log/webdesa-backup.log 2>&1
    ```
  - Sebagai pelengkap bawaan aplikasi (`routes/console.php`), aktifkan pula Laravel Scheduler agar jadwal `portal:backup --retention=14` (`02:30 WIB`) dan `auth:clear-resets` (`03:00 WIB`) berjalan otomatis:
    ```bash
    * * * * * cd /var/www/webdesa && php artisan schedule:run >> /dev/null 2>&1
    ```

### 2.2 Uji Pemulihan (*Restore Drill* Pra-Go-Live & Pemulihan Sistem)
Wajib dijalankan minimal **1 kali sebelum peluncuran** dan dicatat pada [Checklist UAT](checklist-uat-dan-serah-terima-phase-1.md):
1. Uji verifikasi otomatis (*non-destructive*, memeriksa `manifest.json`, checksum SHA-256, integritas SQLite / keterbacaan `.sql`, dan jumlah file public/private pada folder isolasi sementara):
   ```bash
   php artisan portal:restore storage/app/backups/webdesa-backup-YYYYMMDD-HHMMSS.zip --verify-only
   ```
   atau lewat skrip Linux:
   ```bash
   ./docs/scripts/restore-drill.sh
   ```
2. Untuk pemulihan penuh ke sistem live saat darurat (membuat salinan `.pre-restore.bak` untuk SQLite sebelum menimpa):
   ```bash
   php artisan portal:restore /path/to/webdesa-backup-YYYYMMDD-HHMMSS.zip --force
   php artisan optimize:clear
   ```
3. Pada lingkungan MySQL terpisah, pastikan verifikasi pengunduhan dokumen terbit (`/dokumen-publik/{slug}/unduh`) berfungsi tanpa error.
4. Catat tanggal uji, ukuran arsip, checksum, durasi pemulihan, dan hasil verifikasi pada Berita Acara UAT.

---

## 3. Panduan Singkat Pengelola (Admin Dashboard)

1. **Login (`/admin/login`):** Gunakan username individual masing-masing perangkat desa. Akun yang dinonaktifkan otomatis ditolak.
2. **Alur Penerbitan Konten (Berita / Pengumuman / Sambutan / Dokumen / Statistik):**
   - Penulis (`Admin Desa` / `Operator Data`) menyusun konten dan mengklik **Simpan Draft** atau **Ajukan Review** (`pending_review`).
   - `Editor` / `Super Admin` meninjau konten, memilih **Terbitkan**, atau mengembalikan dengan **Catatan Revisi (`rejected`)** bila perlu perbaikan.
   - Akun yang memiliki izin *publish* dapat memilih **Terbitkan Langsung** (*direct publish*) dan seluruh perubahan otomatis tercatat pada `/admin/audit-log`.
3. **Dokumen Publik (`/admin/dokumen`):**
   - Pastikan berkas PDF bebas NIK, nomor KK, alamat pribadi, dan daftar penerima bantuan sosial individual.
   - Dokumen baru masuk ke `private storage` dengan visibilitas `Privat` dan hanya terbuka untuk publik setelah disetujui (`Terbit` + `Publik`).
4. **Impor Excel/CSV (`/admin/impor`):**
   - Selalu unduh template resmi (`.xlsx` / `.csv`) dari langkah 1.
   - Sistem otomatis menolak berkas dengan format `.xls`/`.xlsm` atau berkas yang mengandung header data individu terlarang (`nik`, `no_kk`, `tanggal_lahir`, `dtks`).
   - Data hasil *commit* masuk sebagai `pending_review` untuk ditinjau Editor sebelum tayang publik.
5. **Menonaktifkan Halaman Modul Opsional (`/admin/pengaturan`):**
   - Formulir Pesan Kontak (`/kontak`), Peta Interaktif, Pencarian Publik, serta modul tambahan di luar ruang lingkup inti Phase 1 (`module_development_enabled` untuk `/pembangunan-desa`, `module_apbdes_enabled` untuk `/pembangunan-desa/anggaran`, serta `module_service_guide_enabled` untuk `/layanan-warga` & `/ppid`) dapat dinyalakan/dimatikan kapan saja tanpa mengubah kode atau menghapus data.
6. **Panduan Lengkap & Lembar UAT:** Lihat [Panduan Operasional Admin & SOP Impor](panduan-admin-dan-impor-phase-1.md) dan [Checklist UAT & Berita Acara Serah Terima](checklist-uat-dan-serah-terima-phase-1.md).
