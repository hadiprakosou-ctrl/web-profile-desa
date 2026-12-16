# Deskripsi Lengkap Proyek — Portal Resmi Pemerintah Desa Satriamekar

Dokumen teknis dan fungsional komprehensif untuk aplikasi **Website Resmi Pemerintah Desa Satriamekar**. Disusun langsung berdasarkan implementasi aktual pada repositori Laravel 13, mencakup ruang lingkup sistem, arsitektur perangkat lunak, katalog rute publik dan admin, layanan pengajuan surat online (12 jenis surat) dan pengaduan masyarakat, matriks hak akses berbasis peran (RBAC), skema database relasional, pipeline impor spreadsheet, arsitektur keamanan berlapis, sistem desain antarmuka, serta prosedur operasional produksi dan pengujian otomatis.

| Atribut Proyek | Keterangan |
|---|---|
| **Nama Aplikasi** | Portal Resmi Pemerintah Desa Satriamekar |
| **Wilayah Administratif** | Kecamatan Tambun Utara, Kabupaten Bekasi, Provinsi Jawa Barat |
| **Acuan Kebutuhan** | [Product Requirements Document (PRD v1.3)](prd-v1.3.md), [Spesifikasi UI/UX](ui-ux-spec.md), & [Rancangan Pengajuan Surat Online](rancangan-pengajuan-surat-online.md) |
| **Stack Utama** | PHP `^8.3` (diuji pada PHP `8.5.13`), Laravel `^13.0`, Blade, Tailwind CSS `^4.0`, Alpine.js `^3.17.5`, Chart.js `^4.6.2`, Vite `^7.0.7`, Lucide `^1.81.0` |
| **Paket PHP Inti** | `spatie/laravel-permission` `^8.5`, `maatwebsite/excel` `^4.0`, `mews/purifier` `^3.4`, `laravel/tinker` `^3.0` |
| **Database Target** | MySQL 8.x / MariaDB 10.6+ (lokal MAMP & production), SQLite (`:memory:` untuk PHPUnit) |
| **Lisensi** | [MIT](../LICENSE) |

---

## Daftar Isi

1. [Gambaran Umum & Tujuan Sistem](#1-gambaran-umum--tujuan-sistem)
2. [Ruang Lingkup Phase 1, Kepatuhan Privasi, & Kontrol Fitur Modular](#2-ruang-lingkup-phase-1-kepatuhan-privasi--kontrol-fitur-modular)
3. [Arsitektur Teknis, Stack Teknologi, & Struktur Repositori](#3-arsitektur-teknis-stack-teknologi--struktur-repositori)
4. [Domain Model, PHP Enums, & Skema Database](#4-domain-model-php-enums--skema-database)
5. [Spesifikasi Website Publik & Katalog Rute Publik](#5-spesifikasi-website-publik--katalog-rute-publik)
6. [Dashboard Admin CMS, Autentikasi, RBAC, & Alur Editorial](#6-dashboard-admin-cms-autentikasi-rbac--alur-editorial)
7. [Pipeline Impor Spreadsheet (`.xlsx` / `.csv`), Validasi, & Rollback](#7-pipeline-impor-spreadsheet-xlsx--csv-validasi--rollback)
8. [Arsitektur Keamanan, Privasi Data, & Manajemen Media](#8-arsitektur-keamanan-privasi-data--manajemen-media)
9. [Sistem Desain UI/UX, Peta GIS Interaktif, & Kinerja Frontend](#9-sistem-desain-uiux-peta-gis-interaktif--kinerja-frontend)
10. [Operasional Produksi, Backup/Restore, Pengujian, & CI/CD](#10-operasional-produksi-backuprestore-pengujian--cicd)
11. [Lampiran A: Spesifikasi Kolom, Constraint, & Indeks Database Lengkap](#lampiran-a-spesifikasi-kolom-constraint--indeks-database-lengkap)
12. [Lampiran B: Katalog Model Eloquent, Relasi, Scope, & Helper Domain (42 Model)](#lampiran-b-katalog-model-eloquent-relasi-scope--helper-domain-42-model)
13. [Lampiran C: Alur Eksekusi End-to-End Skenario Kritis](#lampiran-c-alur-eksekusi-end-to-end-skenario-kritis)

---

## 1. Gambaran Umum & Tujuan Sistem

**Portal Resmi Pemerintah Desa Satriamekar** adalah sistem aplikasi web monolitik berbasis Laravel 13 yang berfungsi ganda sebagai **portal keterbukaan informasi publik & pelayanan masyarakat daring bagi warga** sekaligus **dashboard Content Management System (CMS) & pemrosesan layanan internal bagi perangkat Pemerintah Desa**.

Aplikasi dirancang untuk menjawab kebutuhan tata kelola informasi desa modern yang transparan, terstruktur, aman dari kebocoran data pribadi warga, serta realistis dioperasikan oleh perangkat desa dengan pembagian tugas yang jelas antar peran.

### 1.1 Tujuan Utama Sistem

1. **Pusat Informasi Resmi Tunggal Desa:** Menyediakan kanal terverifikasi untuk profil pemerintahan desa, sejarah, visi-misi RPJMDes, struktur perangkat, pembagian wilayah Dusun/RW/RT, berita kegiatan, pengumuman bertanggal kedaluwarsa, dan agenda desa.
2. **Transparansi Data Agregat & Dokumen Publik:** Memublikasikan data kependudukan dalam bentuk statistik agregat per periode (tanpa mengekspose identitas individu) serta arsip regulasi/peraturan desa dengan kendali akses dokumen di luar *webroot*.
3. **Promosi Potensi & Ekonomi Lokal:** Menampilkan potensi desa serta direktori Usaha Mikro, Kecil, dan Menengah (UMKM) warga beserta katalog produk lokal dengan prinsip persetujuan publikasi kontak (*opt-in consent*).
4. **Tata Kelola Redaksional Terkendali (Maker-Checker):** Memisahkan tugas penyusunan konten/data (`Admin Desa` dan `Operator Data`) dari hak persetujuan publikasi (`Editor` dan `Super Admin`) sehingga tidak ada konten mentah maupun data sensitif yang langsung tayang ke publik tanpa peninjauan.
5. **Efisiensi Input Data Massal:** Menyediakan pipeline impor Excel/CSV terpandu dengan tahap staging, pemetaan kolom fleksibel, validasi pratinjau, pencegahan penimpaan historis, serta rollback deterministik bila terjadi kesalahan commit.

### 1.2 Landasan Kepatuhan & Tata Kelola

Perancangan sistem mengacu pada dua prinsip regulasi publik Indonesia:

- **Keterbukaan Informasi Publik (UU No. 14 Tahun 2008 / KIP):** Pemisahan kategori informasi regulasi desa, informasi berkala, serta-merta, dan tersedia setiap saat, ditambah penyimpanan arsip dokumen terklasifikasi.
- **Pelindungan Data Pribadi (UU No. 27 Tahun 2022 / PDP):** Pembatasan ketat agar portal informasi publik Phase 1 tidak menjadi tempat penampungan data sensitif warga (NIK, KK, kelahiran individual, DTKS/bansos), disertai perlindungan *small-cell disclosure* pada tabel/grafik demografi dan persetujuan tertulis untuk kontak UMKM maupun kepala wilayah.

---

## 2. Ruang Lingkup Phase 1, Kepatuhan Privasi, & Kontrol Fitur Modular

Salah satu keputusan arsitektur paling penting dalam proyek ini adalah **disiplin batas ruang lingkup Phase 1** yang ditegakkan hingga level skema database, validasi form, dan saklar pengaturan (`site_settings`).

### 2.1 Batasan Tegas Phase 1 (*Out-of-Scope Enforcement*)

Berbeda dengan Sistem Informasi Desa (SID) transaksi penuh, portal Phase 1 secara sadar **tidak mengimplementasikan**:

| Fitur / Entitas yang Dibatasi | Alasan Arsitektural & Privasi | Bukti Penegakan di Kode |
|---|---|---|
| **Registrasi / Login Akun Warga** | Portal publik murni bersifat baca & unduh informasi resmi tanpa akun pengunjung. | Tidak ada rute registrasi publik di [routes/web.php](../routes/web.php); autentikasi hanya pada grup `/admin` (`guard: admin`). |
| **Tabel & Kolom Data Penduduk Individual (`residents`, `citizens`, NIK, KK)** | Mencegah risiko kebocoran data kependudukan pribadi pada server web publik. | [Subfase11FoundationTest.php](../tests/Feature/Subfase11FoundationTest.php) & [Subfase15GalleryDocumentsSearchSeoTest.php](../tests/Feature/Subfase15GalleryDocumentsSearchSeoTest.php) memverifikasi nol tabel SID terlarang di skema database. |
| **Impor Kolom Identitas Pribadi / Bansos** | Memblokir upaya tidak sengaja mengunggah rekap warga berisi NIK/KK lewat Excel. | Daftar 17 header terlarang pada `config('desa.import.forbidden_headers')` di [config/desa.php](../config/desa.php) ditolak saat parsing oleh `SpreadsheetImportReader`. |
| **Pengaduan & Aspirasi Bertiket Terpisah (`citizen_reports`)** | Tabel modul aspirasi lama dihapus permanen (`2026_12_07_000001`), lalu digantikan implementasi baru **Pengaduan Masyarakat (`village_complaints`)** yang terisolasi di bawah menu Pelayanan Masyarakat tanpa pelacakan publik (*no public tracing*), dengan lampiran privat dan ringkasan publik teranonim oleh `Editor`. | [ProductionHardeningTest.php](../tests/Feature/ProductionHardeningTest.php) memastikan `citizen_reports` tetap tidak ada, sementara [VillageComplaintModuleTest.php](../tests/Feature/VillageComplaintModuleTest.php) menguji modul pengaduan baru. |
| **Pengajuan Surat Online (12 Jenis Surat) Tanpa Pelacakan Publik & Tanpa Marketplace** | Warga dapat mengajukan 12 jenis surat keterangan/pengantar tanpa akun login (`letter_applications` dengan enkripsi NIK/KK & lampiran di disk `private`); admin hanya menyetujui (otomatis mengisi template siap cetak A4 + mengirim/menyiapkan WhatsApp ambil surat) atau menolak dengan alasan wajib; warga tidak bisa melacak surat secara daring. Direktori UMKM tetap murni informatif tanpa transaksi/pembayaran. | [LetterApplicationModuleTest.php](../tests/Feature/LetterApplicationModuleTest.php) memastikan 12 surat, enkripsi PII, privat storage, penolakan `/pelayanan/lacak` (`404`), alur approve/reject, WhatsApp, dan cetak template. |

### 2.2 Saklar Fitur Modular Berbasis `site_settings`

Untuk menjaga halaman inti tetap fokus pada cakupan Phase 1 sekaligus memungkinkan pengembangan bertahap tanpa mengubah kode, visibilitas modul tambahan dikendalikan secara terpusat melalui tabel `site_settings` dan helper `SiteSetting::isEnabled()`:

| Kunci `setting_key` | Default Seeder / Migrasi | Fungsi & Dampak Saat Nonaktif (`0`) | Persyaratan Tambahan |
|---|---|---|---|
| `module_map_enabled` | `1` (Aktif) | Menampilkan/menyembunyikan peta Leaflet interaktif di Beranda, `/profil/peta`, dan `/kontak`. | Tetap membutuhkan koordinat `latitude` & `longitude` kantor desa terisi. |
| `module_search_enabled` | `1` (Aktif) | Mengaktifkan kolom pencarian desktop/mobile serta endpoint `GET /pencarian` (mengembalikan `404` bila `0`). | Rate-limit `public-search` (20 permintaan/menit). |
| `module_contact_form_enabled` | `0` (Nonaktif) | Menyembunyikan formulir pesan kontak di `/kontak` dan menolak `POST /kontak` (`404`). | Tidak dapat diaktifkan di `/admin/profil` atau `/admin/pengaturan` sebelum `TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY` terisi (`config('services.turnstile.configured')`). |
| `module_development_enabled` | `0` (Nonaktif) | Menonaktifkan `/pembangunan-desa`, `/pembangunan-desa/realisasi`, dan detail proyek (`404`), menyembunyikan tab/tautan di navigasi, beranda, footer, dan `sitemap.xml`. | Dinonaktifkan default oleh [2026_12_07_000002_disable_non_phase1_modules_by_default.php](../database/migrations/2026_12_07_000002_disable_non_phase1_modules_by_default.php). |
| `module_apbdes_enabled` | `0` (Nonaktif) | Menonaktifkan halaman `/pembangunan-desa/anggaran` (`404`) serta menyembunyikan tautan navigasi/footer/beranda. | Data `budget_reports` & `budget_entries` tetap tersimpan utuh di database saat di-toggle. |
| `module_service_guide_enabled` | `0` (Nonaktif) | Menonaktifkan `/layanan-warga`, `/layanan-warga/{slug}`, `/ppid` (`404`), serta mengeluarkan item layanan/PPID dari hasil `/pencarian` dan `/sitemap.xml`. | Tidak meminta atau menyimpan NIK warga pada formulir/panduan mana pun. |
| `module_letter_submission_enabled` | `1` (Aktif) | Mengaktifkan menu **Pelayanan Masyarakat → Pengajuan Surat Online** (`/pelayanan/pengajuan-surat`) untuk 12 jenis surat desa tanpa pelacakan publik (`404` bila `0`). | Data NIK/KK dienkripsi (`Crypt`) & lampiran disimpan di disk `private/letter-documents`. |
| `module_complaints_enabled` | `1` (Aktif) | Mengaktifkan menu **Pelayanan Masyarakat → Pengaduan Masyarakat** (`/pelayanan/pengaduan`) tanpa pelacakan publik (`404` bila `0`). | Lampiran disimpan di `private/complaint-attachments`; ringkasan publik teranonim butuh izin `complaints.publish`. |
| `footer_copyright_year` | `'2026'` | Tahun hak cipta pada footer publik (`integer` antara `2020` hingga `2100`). | Dikelola via `/admin/pengaturan`. |
| `village_boundary_geojson` | *(opsional JSON)* | Menimpa file statis default `public/geojson/satriamekar-boundary.geojson` bila diisi GeoJSON valid (`FeatureCollection`, `Feature`, `Polygon`, atau `MultiPolygon`, maks `200.000` karakter). | Divalidasi oleh `UpdateSiteSettingsRequest`. |

> **Catatan Arsitektur Toggle:** Halaman dashboard admin (`/admin/anggaran`, `/admin/proyek-pembangunan`, `/admin/layanan-warga`, `/admin/ppid`) tetap dapat diakses oleh pengelola berwenang agar data tahun berjalan dapat disusun dan ditinjau terlebih dahulu di belakang layar sebelum saklar modul diaktifkan ke publik melalui `/admin/pengaturan`.

---

## 3. Arsitektur Teknis, Stack Teknologi, & Struktur Repositori

### 3.1 Stack Perangkat Lunak & Dependensi

#### Dependensi Backend ([composer.json](../composer.json))

| Paket | Versi / Constraint | Peran dalam Sistem |
|---|---|---|
| `php` | `^8.3` | Runtime bahasa server-side dengan dukungan *backed enums*, typed properties, dan ekstensi `fileinfo`, `mbstring`, `gd`, `zip`, `pdo_mysql`/`pdo_sqlite`. |
| `laravel/framework` | `^13.0` | Framework inti aplikasi web, routing, Eloquent ORM, validasi, migrasi, session database, cache, rate limiter, serta scheduler. |
| `spatie/laravel-permission` | `^8.5` | Manajemen Role-Based Access Control (RBAC) dengan guard khusus `admin` dan kustomisasi nama tabel pivot. |
| `maatwebsite/excel` | `^4.0` (bersama `phpoffice/phpspreadsheet`) | Pembacaan chunk `.xlsx`/`.csv`, konversi tanggal serial Excel, serta pembuatan template resmi `.xlsx`/`.csv`. |
| `mews/purifier` | `^3.4` | Sanitasi HTML berbasis whitelist (*sanitize-on-write*) melalui profil `editorial` guna meniadakan payload XSS pada teks kaya. |
| `laravel/tinker` | `^3.0` | Konsol interaktif Artisan untuk inspeksi dan pemeliharaan lokal. |
| `laravel/pint` *(dev)* | `^1.27` | Pemformatan dan pengecekan gaya kode PSR-12/Laravel (`vendor/bin/pint --test`). |
| `phpunit/phpunit` *(dev)* | `^12.5.12` | Eksekutor 61 pengujian unit & fitur berbasis SQLite `:memory:` / database test. |
| `nunomaduro/collision`, `mockery/mockery`, `fakerphp/faker`, `laravel/pail` *(dev)* | Terbaru sesuai lock | Pelaporan galat CLI, mocking layanan HTTP/Turnstile, data uji, dan tailing log. |

#### Dependensi Frontend ([package.json](../package.json) & [vite.config.js](../vite.config.js))

| Paket | Versi / Constraint | Peran dalam Sistem |
|---|---|---|
| `vite` + `laravel-vite-plugin` | `^7.0.7` / `^2.0.0` | Bundler aset frontend dengan manifest CSP-nonce dan entry point `app.css`, `app.js`, serta `statistik-charts.js`. |
| `tailwindcss` + `@tailwindcss/vite` | `^4.0.0` | Utility-first CSS v4 menggunakan `@theme` design tokens di `resources/css/app.css`. |
| `alpinejs` | `^3.17.5` | Interaktivitas ringan UI (dropdown navigasi desktop, drawer mobile, tab beranda, filter tabel/grafik statistik, jam layanan real-time, accordion). |
| `chart.js` | `^4.6.2` | Visualisasi grafik demografi (horizontal bar usia, bar pendidikan, doughnut pekerjaan) yang di-import secara dinamis per kebutuhan. |
| `lucide` | `^1.81.0` | Referensi ikon; di Blade dirangkum menjadi komponen SVG inline terkurasi (`components/ui/icon.blade.php`) agar bebas request ekstra. |
| `axios`, `concurrently` *(dev)* | `^1.11.0` / `^9.0.1` | Klien HTTP bawaan Laravel & orkestrasi proses `composer run dev` (`serve`, `queue:listen`, `pail`, `npm run dev`). |

### 3.2 Diagram Arsitektur Lapisan Aplikasi

```mermaid
flowchart TB
    Visitor["Pengunjung Publik / Browser"]
    AdminBrowser["Pengelola Internal / Browser"]

    subgraph HTTP["Lapisan HTTP & Middleware (bootstrap/app.php & routes/web.php)"]
        PubHdr["Middleware public.headers\n(PublicSecurityHeaders: Nonce CSP, COOP, CORP, HSTS, Gzip)"]
        AdmHdr["Middleware admin.headers\n(AdminSecurityHeaders: DENY Frame, noindex, no-store CSP)"]
        AuthAdm["Middleware auth:admin & admin.active\n(EnsureAdminIsActive + RateLimiter)"]
        PermMW["Middleware Spatie permission:...\n(+ Gate::before Super Admin)"]
    end

    subgraph Controllers["Lapisan Controller & FormRequest"]
        PubCtrl["15 Public Controllers\n(Home, Profile, News, Statistics, Potential,\nGallery, Document, Search, Seo, Contact, Opsional)"]
        AdmCtrl["24 Admin Controllers + 34 FormRequests\n(Dashboard, CRUD Editorial, Review, Users,\nRoles, Settings, Audit, Import Wizard)"]
    end

    subgraph Services["Lapisan Domain Services & Cache"]
        Workflow["ContentWorkflowService\n(Draft / PendingReview / Published / Rejected / Archived)"]
        Sanitizer["HtmlSanitizerService\n(Mews Purifier profil 'editorial')"]
        Disclosure["PublicStatisticsDisclosureService\n(Small-cell merge & suppression >= 5)"]
        MediaSvc["MediaStorageService\n(MIME finfo + WebP optimizer <= 1600px)"]
        ImportPipe["Pipeline Impor (app/Services/Import)\nReader -> Validator -> Commit -> Rollback -> Exporter"]
        AuditSvc["AuditLogService\n(Append-only + redaction key sensitif)"]
        CacheSupport["PublicPageCache & VillageProfile::current()\n(Cache versioned + auto model-hook invalidation)"]
        Turnstile["TurnstileVerifier\n(Verifikasi token Cloudflare HTTP API)"]
    end

    subgraph Storage["Persistensi Data & Berkas"]
        DB[("Database Relasional\nMySQL 8 / MariaDB / SQLite")]
        DiskPub["Disk 'public'\n(storage/app/public/uploads)\nWebP/JPG/PNG tersimpan di symlink /storage"]
        DiskPriv["Disk 'private'\n(storage/app/private/documents & imports)\nTerisolasi di luar webroot"]
        BackupZip["Arsip Backup ZIP + manifest SHA-256\n(storage/app/backups)"]
    end

    Visitor --> PubHdr --> PubCtrl
    AdminBrowser --> AdmHdr --> AuthAdm --> PermMW --> AdmCtrl

    PubCtrl --> Disclosure
    PubCtrl --> CacheSupport
    PubCtrl --> Turnstile
    PubCtrl --> DiskPriv

    AdmCtrl --> Workflow
    AdmCtrl --> Sanitizer
    AdmCtrl --> MediaSvc
    AdmCtrl --> ImportPipe
    AdmCtrl --> AuditSvc

    MediaSvc --> DiskPub
    MediaSvc --> DiskPriv
    ImportPipe --> DiskPriv
    Services --> DB
    PubCtrl --> DB
    CacheSupport --> DB
    DB --> BackupZip
    DiskPub --> BackupZip
    DiskPriv --> BackupZip
```

### 3.3 Konfigurasi Inti & Environment

Aplikasi mendefinisikan variabel konfigurasi utama pada [.env.example](../.env.example) dan [config/desa.php](../config/desa.php):

- **Lokalisasi & Waktu:** `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`, `APP_TIMEZONE=Asia/Jakarta` (seluruh tampilan jam pelayanan, jadwal cron, dan penanda tanggal menggunakan zona WIB).
- **Autentikasi & Sesi:** Guard default untuk admin dipisahkan via `config/auth.php` (`guards.admin`, broker password `admin_users`, tabel token `admin_password_reset_tokens`), hashing `BCRYPT_ROUNDS=12`, driver sesi `database` (`SESSION_LIFETIME=120`), serta dukungan `TRUSTED_PROXIES` di `bootstrap/app.php` untuk deployment di balik Nginx/Cloudflare proxy.
- **Guardrail Aplikasi ([config/desa.php](../config/desa.php)):**
  - `desa.storage.public_disk` = `'public'`, `private_disk` = `'private'`, `documents_dir` = `'documents'`, `imports_dir` = `'imports'`.
  - `desa.import.max_file_kb` = `2048`, `max_rows` = `2000`, `chunk_size` = `200`, `allowed_extensions` = `['xlsx', 'csv']`, plus 17 `forbidden_headers`.
  - `desa.seo.allow_indexing` = `false` secara default agar lingkungan staging/demo tidak terindeks mesin pencari sebelum go-live resmi.
  - `desa.statistics.small_cell_threshold` = `max(2, env('STATISTICS_SMALL_CELL_THRESHOLD', 5))`.

### 3.4 Struktur Lengkap Direktori Repositori

```text
WebDesa/
├── .github/workflows/tests.yml          # Pipeline CI GitHub Actions (Vite build, Pint, PHPUnit)
├── .env.example                         # Template konfigurasi lingkungan, SMTP, Turnstile, & guardrail
├── composer.json / package.json         # Manifest dependensi PHP/JS & skrip otomatisasi
├── server.php                           # Router lokal PHP dengan gzip, cache header, & blokir dotfile
├── vite.config.js                       # Konfigurasi input asset Vite (CSS, JS, statistik-charts)
├── bootstrap/app.php                    # Konfigurasi routing, trusted proxies, alias middleware, & redirect guest
├── app/
│   ├── Console/Commands/                # 4 Artisan command: backup, restore, security-check, optimize-images
│   ├── Enums/                           # 12 Backed Enums domain desa, status, dimensi, impor, & PPID
│   ├── Http/
│   │   ├── Controllers/Admin/           # 24 controller dashboard & CMS internal
│   │   ├── Controllers/Public/          # 15 controller halaman publik, unduhan privat, pencarian, & SEO
│   │   ├── Middleware/                  # PublicSecurityHeaders, AdminSecurityHeaders, EnsureAdminIsActive
│   │   └── Requests/Admin/              # 34 FormRequest validasi otorisasi & aturan input ketat
│   ├── Models/                          # 42 model Eloquent relasional & helper domain
│   ├── Providers/AppServiceProvider.php # Gate::before Super Admin, 4 RateLimiter, View Composers, Cache Hooks
│   ├── Services/                        # 6 layanan inti + 5 layanan pipeline impor di Services/Import/
│   └── Support/PublicPageCache.php      # Manajemen versi cache beranda/anggaran & hidrasi model aman
├── config/
│   ├── auth.php                         # Konfigurasi dual-guard (web & admin) serta password broker
│   ├── desa.php                         # Guardrail impor, storage privat, SEO, & small-cell threshold
│   ├── filesystems.php                  # Definisi disk 'private' (storage/app/private) & 'public'
│   ├── permission.php                   # Konfigurasi Spatie RBAC & kustomisasi nama tabel pivot admin
│   ├── purifier.php                     # Konfigurasi HTMLPurifier termasuk profil 'editorial'
│   └── services.php                     # Konfigurasi verifikasi Cloudflare Turnstile
├── database/
│   ├── migrations/                      # 20 berkas migrasi (total 55 tabel aktif, bebas tabel SID)
│   └── seeders/                         # 15 seeder (RBAC, pengaturan, kategori, template impor, akun, demo)
├── docs/
│   ├── deskripsi-proyek.md              # Dokumen ini (referensi arsitektur & fungsional lengkap)
│   ├── prd-v1.3.md / ui-ux-spec.md      # Spesifikasi kebutuhan produk & antarmuka pengguna
│   ├── erd-dan-data-dictionary-phase-1.md
│   ├── panduan-admin-dan-impor-phase-1.md
│   ├── panduan-operasional-deployment-dan-backup-phase-1.md
│   ├── checklist-uat-dan-serah-terima-phase-1.md
│   ├── subfase-1-1-checklist-dan-inventaris-data.md
│   └── scripts/                         # backup.sh & restore-drill.sh untuk otomasi cron Linux
├── public/
│   ├── fonts/                           # Font lokal inter-latin.woff2 & plus-jakarta-sans-latin.woff2
│   └── geojson/                         # satriamekar-boundary.geojson & satriamekar-pois.json (10 POI)
├── resources/
│   ├── css/app.css                      # Token warna Tailwind v4, font-face lokal, & .editorial-prose
│   ├── js/                              # app.js (Alpine) & statistik-charts.js (Chart.js lazy loader)
│   └── views/
│       ├── layouts/                     # public.blade.php, admin.blade.php, guest-admin.blade.php
│       ├── components/                  # cards, forms, map/village-map, botanical, & ui components
│       ├── admin/                       # Blade views untuk seluruh modul admin
│       └── pages/                       # Blade views untuk seluruh halaman publik & modul opsional
├── routes/
│   ├── web.php                          # Definisi rute publik (/) & admin (/admin)
│   └── console.php                      # Definisi cron schedule harian (backup 02:30, clear-resets 03:00 WIB)
└── tests/
    ├── Feature/                         # 13 suite Feature test (60 kasus uji)
    └── Unit/ExampleTest.php             # 1 suite Unit test (1 kasus uji)
```

---

## 4. Domain Model, PHP Enums, & Skema Database

### 4.1 Katalog PHP Backed Enums (`app/Enums/`)

Seluruh status bisnis, kategori terstruktur, dan klasifikasi domain dimodelkan memakai PHP 8.3 String Backed Enum agar konsisten antara validasi controller, cast Eloquent, label antarmuka, dan warna badge UI:

| Enum Class | Nilai Kasus (`value`) | Label Indonesia / Metadata Utama |
|---|---|---|
| `ContentStatus` | `draft`, `pending_review`, `rejected`, `published`, `archived` | `Draft`, `Menunggu Review`, `Perlu Revisi`, `Terbit`, `Arsip` (memiliki metode `badgeTone()` & `icon()`). |
| `AdministrativeUnitType` | `DUSUN`, `RW`, `RT` | `Dusun`, `RW`, `RT` (menegakkan hierarki Dusun → RW → RT). |
| `AnnouncementPriority` | `penting`, `info` | `PENTING` (tone `warning`, ikon `alert-circle`), `INFO` (tone `mist`, ikon `info`). |
| `BoundaryDirection` | `north`, `south`, `east`, `west` | `Sebelah Utara`, `Sebelah Selatan`, `Sebelah Timur`, `Sebelah Barat`. |
| `BudgetSection` | `revenue`, `expenditure`, `financing` | `Sumber Pendapatan`, `Belanja per Bidang`, `Pembiayaan Netto` (plus `tableHeading()`). |
| `DemographicDimension` | `age_group`, `education`, `occupation`, `region` | `Kelompok Usia` (`horizontal_bar`), `Tingkat Pendidikan` (`bar`), `Jenis Pekerjaan` (`doughnut`), `Distribusi Wilayah / Dusun` (`table`). |
| `EventStatus` | `upcoming`, `ongoing`, `completed`, `cancelled` | `Akan Datang`, `Sedang Berlangsung`, `Selesai`, `Dibatalkan`. |
| `ImportBatchStatus` | `uploaded`, `validating`, `preview`, `committed`, `rolled_back`, `failed`, `cancelled` | Status mesin state pipeline impor & rollback terkendali. |
| `ImportDatasetKey` | `demographic_snapshots`, `demographic_breakdowns`, `administrative_units`, `village_officials`, `business_profiles`, `business_products`, `village_potentials` | Pemetaan ke tabel target melalui `targetTable()` dan guardrail `allowsUpdateDuplicate()` (`false` pada `demographic_snapshots`). |
| `PpidClassification` | `periodic`, `immediate`, `everytime` | `Informasi Berkala`, `Informasi Serta-Merta`, `Tersedia Setiap Saat`. |
| `ServiceGuideCategory` | `population_admin`, `domicile_move`, `business_license`, `social_welfare`, `marriage_family` | `Kependudukan (KTP / KK / Akta)`, `Domisili & Pindah Datang`, `Usaha & UMKM (SKU)`, `Keringanan & Sosial (SKTM)`, `Nikah & Keluarga (N1–N4)`. |
| `VillageWorkStatus` | `planned`, `ongoing`, `completed`, `delayed` | `Direncanakan`, `Sedang Dikerjakan`, `Selesai 100%`, `Penyesuaian Jadwal`. |
| `LetterApplicationStatus` | `submitted`, `under_review`, `revision_requested`, `approved`, `ready_for_pickup`, `completed`, `rejected`, `cancelled` | Status siklus pengajuan surat (`Menunggu Keputusan`, `Disetujui (Siap Diambil)`, `Ditolak`, dll.). |
| `LetterDeliveryMode` | `office_pickup`, `digital_download` | Mode penyerahan surat (default `Ambil di Kantor Desa`). |
| `LetterDocumentStatus` | `pending`, `valid`, `invalid` | Status pemeriksaan berkas lampiran pengajuan surat. |
| `ComplaintCategory` | `infrastruktur`, `lingkungan`, `pelayanan_publik`, `keamanan_ketertiban`, `sosial_kesehatan`, `saran_pembangunan`, `lainnya` | 7 kategori laporan dan aspirasi masyarakat. |
| `ComplaintPriority` | `low`, `normal`, `high`, `urgent` | Tingkat prioritas penanganan aduan (`Rendah`, `Normal`, `Prioritas Tinggi`, `Mendesak`). |
| `ComplaintStatus` | `submitted`, `verified`, `in_progress`, `resolved`, `rejected` | Status penanganan pengaduan (`Diterima`, `Diverifikasi`, `Ditindaklanjuti`, `Selesai`, `Ditolak / Tidak Valid`). |

### 4.2 Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    admin_users ||--o{ admin_user_roles : assigned
    roles ||--o{ admin_user_roles : has
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : included
    admin_users ||--o{ audit_logs : generates
    admin_users ||--o{ site_settings : updates

    media_assets ||--o{ village_profile : "logo & hero"
    media_assets ||--o{ village_greetings : photo
    media_assets ||--o{ village_history : cover
    media_assets ||--o{ history_milestones : illustrates
    media_assets ||--o{ village_officials : portrait
    media_assets ||--o{ news_posts : thumbnail
    media_assets ||--o{ announcements : attachment
    media_assets ||--o{ events : cover
    media_assets ||--o{ village_potentials : cover
    media_assets ||--o{ business_profiles : cover
    media_assets ||--o{ business_products : image
    media_assets ||--o{ gallery_albums : cover
    media_assets ||--o{ gallery_items : photo
    media_assets ||--o{ village_videos : thumbnail
    media_assets ||--o{ public_documents : "private file"

    village_history ||--o{ history_milestones : details
    village_visions ||--o{ village_missions : has
    administrative_units ||--o{ administrative_units : parent_of
    organizational_positions ||--o{ organizational_positions : parent_of
    organizational_positions ||--o{ village_officials : assigned_to
    village_officials ||--o{ village_greetings : delivers

    demographic_snapshots ||--o{ demographic_breakdowns : contains
    administrative_units ||--o{ demographic_breakdowns : scopes
    public_documents ||--o{ demographic_snapshots : sources

    news_categories ||--o{ news_posts : categorizes
    admin_users ||--o{ news_posts : authors
    news_posts ||--o{ events : related_to

    potential_categories ||--o{ village_potentials : categorizes
    administrative_units ||--o{ village_potentials : located_in
    business_categories ||--o{ business_profiles : categorizes
    administrative_units ||--o{ business_profiles : located_in
    business_profiles ||--o{ business_products : offers

    gallery_albums ||--o{ gallery_items : contains
    document_categories ||--o{ public_documents : categorizes

    admin_users ||--o{ import_batches : uploads
    import_batches ||--o{ import_staging_rows : stages
    import_batches ||--o{ import_batch_changes : tracks

    budget_reports ||--o{ budget_entries : details
    budget_reports ||--o{ village_works : funds
    administrative_units ||--o{ village_works : located_in
    village_works ||--o{ village_work_updates : logs
    public_documents ||--o{ public_service_guides : forms
    public_documents ||--o{ ppid_information_items : attaches
```

### 4.3 Katalog Lengkap 55 Tabel Database & Perilaku Model

Seluruh tabel diciptakan melalui 20 berkas migrasi di `database/migrations/` (2 tabel modul aspirasi warga pada migrasi `2026_12_05_000002` telah dihapus permanen melalui migrasi `2026_12_07_000001`, menyisakan **47 tabel domain/RBAC/admin + 8 tabel infrastruktur Laravel = 55 tabel aktif**).

#### Kelompok A — Akun Internal, RBAC Spatie, Pengaturan Situs, & Audit Log (9 Tabel)

1. **`admin_users`** (Model: `AdminUser`, guard `admin`):
   - Kolom: `id`, `name` (150), `username` (80, UNIQUE), `email` (190, UNIQUE), `password_hash` (255), `remember_token`, `is_active` (`boolean`, default `true`), `last_login_at`, `created_at`, `updated_at`.
   - Catatan implementasi: `AdminUser` meng-override `getAuthPasswordName()` dan `getAuthPassword()` agar mengarah ke kolom `password_hash`, menyembunyikan `password_hash` & `remember_token` dari serialisasi, serta mendeklarasikan `$guard_name = 'admin'`.
2. **`admin_password_reset_tokens`**: Menyimpan `email`, `token` ter-hash, dan `created_at` khusus broker reset password `admin_users` (`expire = 60` menit, `throttle = 60` detik di `config/auth.php`).
3. **`roles`**: Daftar peran RBAC (`id`, `name` UNIQUE per `guard_name`, `description` nullable 255).
4. **`permissions`**: Daftar hak akses granular (`id`, `name` UNIQUE per `guard_name`, `description` nullable 255).
5. **`admin_user_roles`**, **`admin_user_permissions`**, **`role_permissions`**: Tabel pivot `spatie/laravel-permission` yang namanya dikustomisasi pada `config/permission.php` dengan `ON DELETE CASCADE`.
6. **`site_settings`** (Model: `SiteSetting`, tanpa `CREATED_AT`):
   - Kolom: `id`, `setting_key` (100, UNIQUE), `setting_value` (`TEXT`), `value_type` (`string`/`boolean`/`integer`/`json`), `is_public`, `updated_by` (FK -> `admin_users`), `updated_at`.
   - Hook model `saved`/`deleted` otomatis membersihkan cache `site_settings.all`.
7. **`audit_logs`** (Model: `AuditLog`, `$timestamps = false`):
   - Kolom: `id`, `admin_user_id` (FK `nullOnDelete`), `action`, `entity_type`, `entity_id`, `summary` (255), `old_values_json`, `new_values_json`, `ip_address` (45), `user_agent` (500), `created_at`.
   - **Immutability Enforcement:** Hook `static::updating` dan `static::deleting` pada model `AuditLog` melempar `LogicException('Entri audit log bersifat append-only...')` untuk menjamin catatan audit tidak dapat diubah atau dihapus lewat Eloquent.

#### Kelompok B — Profil Desa, Sejarah, Visi-Misi, & Kelembagaan (10 Tabel)

1. **`village_profile`** (Model: `VillageProfile`, single-row, tanpa `CREATED_AT`):
   - Menyimpan `village_name`, `official_name`, `subdistrict_name`, `regency_name`, `province_name`, `address`, `postal_code`, `phone`, `email`, `whatsapp`, `operational_hours_json` (`array`), `social_links_json` (`array`), `latitude`, `longitude`, `area_km2`, `logo_media_id`, `hero_media_id`, `updated_by`, `updated_at`.
   - **Cache-Safe Serialization:** `VillageProfile::current()` menyimpan atribut mentah (`array` primitif) beserta atribut `logoMedia` dan `heroMedia` ke cache `village_profile.current_payload`, lalu merekonstruksi model dengan `newFromBuilder()` agar sepenuhnya kompatibel dengan kebijakan Laravel 13 `serializable_classes => false`.
2. **`organizational_positions`** (Model: `OrganizationalPosition`): Hierarki jabatan desa (`parent_position_id` self-FK, `position_code` UNIQUE mis. `KADES`, `position_name`, `unit_name`, `sort_order`, `is_active`).
3. **`village_officials`** (Model: `VillageOfficial`): Profil pejabat/perangkat desa (`position_id` FK -> `organizational_positions`, `name`, `bio`, `photo_media_id`, `term_start`, `term_end`, `display_order`, `is_active`, `status` editorial, `import_batch_id`).
4. **`village_greetings`** (Model: `VillageGreeting`): Sambutan Kepala Desa (`village_official_id`, `speaker_name`, `speaker_title`, `term_label`, `headline`, `excerpt`, `body` tersanitasi, `photo_media_id`, `status`, `published_at`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`).
5. **`village_history`** (Model: `VillageHistory`): Narasi sejarah desa (`title`, `content` tersanitasi, `cover_media_id`, `source_note`, `status`, `updated_by`, `reviewed_by`, `reviewed_at`).
6. **`history_milestones`** (Model: `HistoryMilestone`): Lini masa tonggak sejarah (`village_history_id` FK `cascadeOnDelete`, `year_label`, `event_title`, `description`, `media_asset_id`, `sort_order`, `status`).
7. **`village_visions`** (Model: `VillageVision`): Visi pembangunan periode RPJMDes (`vision_text`, `period_start`, `period_end`, `source_note`, `is_current`, `status`, `created_by`, `reviewed_by`, `reviewed_at`).
8. **`village_missions`** (Model: `VillageMission`): Daftar misi terurut per visi (`vision_id` FK `cascadeOnDelete`, `mission_text`, `sort_order`, `status`).
9. **`village_boundaries`** (Model: `VillageBoundary`): Batas geografis 4 arah mata angin (`direction` `BoundaryDirection`, `neighbor_name`, `neighbor_subdistrict`, `source_note`, `updated_at`).
10. **`administrative_units`** (Model: `AdministrativeUnit`): Hierarki pembagian wilayah Dusun, RW, dan RT (`parent_id` self-FK, `unit_type` `AdministrativeUnitType`, `unit_code` UNIQUE, `unit_name`, `head_name` nullable, `head_name_public` boolean opt-in, `sort_order`, `is_active`, `import_batch_id`).

#### Kelompok C — Statistik Kependudukan Agregat (2 Tabel)

1. **`demographic_snapshots`** (Model: `DemographicSnapshot`):
   - Kolom: `period_year`, `period_key`, `period_date`, `population_total`, `male_total`, `female_total`, `household_total`, `source_document_id` (FK nullable -> `public_documents`), `source_note`, `indicator_notes`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`, `published_at`, `import_batch_id`.
   - Constraint unik: `(period_year, period_key)` sehingga riwayat antar periode tersimpan berdampingan secara historis tanpa saling menimpa.
   - Helper model: `periodLabel()`, `malePercentage()`, `femalePercentage()`.
2. **`demographic_breakdowns`** (Model: `DemographicBreakdown`):
   - Kolom: `snapshot_id` (FK `cascadeOnDelete`), `dimension` (`DemographicDimension`), `category_name` (120), `administrative_unit_id` (FK nullable), `population_count`, `sort_order`, `import_batch_id`.
   - Constraint unik: `(snapshot_id, dimension, category_name)`.

#### Kelompok D — Informasi Publik Desa (4 Tabel)

1. **`news_categories`** (Model: `NewsCategory`): `id`, `name`, `slug` UNIQUE, `description`, `is_active` (relasi `posts()` dengan proteksi hapus bila kategori masih dipakai berita).
2. **`news_posts`** (Model: `NewsPost`, `SoftDeletes`): `category_id`, `author_id`, `title`, `slug` UNIQUE, `excerpt`, `body` tersanitasi, `thumbnail_media_id`, `is_featured`, `status`, `published_at`, `reviewed_by`, `reviewed_at`, `rejection_note`, `meta_title`, `meta_description`, plus composite index `(status, published_at, is_featured)` dan scope `published()` (termasuk cek jadwal `published_at <= now()`).
3. **`announcements`** (Model: `Announcement`, `SoftDeletes`): `title`, `slug` UNIQUE, `content` tersanitasi, `priority` (`AnnouncementPriority`), `attachment_media_id`, `starts_at`, `ends_at`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`. Scope `activePublic()` secara otomatis memfilter pengumuman `published` yang berada di dalam rentang waktu aktif `starts_at <= now() <= ends_at`.
4. **`events`** (Model: `Event`, `SoftDeletes`): `title`, `slug` UNIQUE, `description` tersanitasi, `starts_at`, `ends_at`, `location`, `organizer_name`, `event_status` (`EventStatus`), `publish_status` (`ContentStatus`), `cover_media_id`, `related_news_id`, `created_by`.

#### Kelompok E — Potensi Desa & Direktori UMKM (5 Tabel)

1. **`potential_categories`** (Model: `PotentialCategory`): Kategori potensi desa (`wisata-kebudayaan`, `pertanian-perkebunan`, `peternakan-perikanan`, `kerajinan-industri-lokal`).
2. **`village_potentials`** (Model: `VillagePotential`, `SoftDeletes`): `category_id`, `title`, `slug` UNIQUE, `description`, `location`, `administrative_unit_id`, `latitude`, `longitude`, `cover_media_id`, `source_note`, `is_featured`, `status`, `published_at`, `import_batch_id`.
3. **`business_categories`** (Model: `BusinessCategory`): Kategori usaha UMKM (`kuliner-makanan-olahan`, `kerajinan-konveksi`, `pertanian-pangan`, `jasa-perdagangan`, `peternakan-perikanan`).
4. **`business_profiles`** (Model: `BusinessProfile`, `SoftDeletes`): Profil pelaku usaha lokal dengan `business_code` UNIQUE nullable, `owner_display_name`, `administrative_unit_id`, `public_phone`, `public_contact_consent`, `consent_note`, `is_featured`, `is_active`, `status`, `published_at`, `import_batch_id`. Helper `visiblePublicPhone()` dan `whatsappHref()` memastikan nomor kontak (`https://wa.me/62...`) **hanya** dirender bila `public_contact_consent === true`.
5. **`business_products`** (Model: `BusinessProduct`, `SoftDeletes`): Katalog produk terikat `business_id` (`cascadeOnDelete`), memuat `product_name`, `slug` UNIQUE, `description`, `packaging_info`, `certification_note` (mis. PIRT/Halal), `price_label` (teks deskriptif harga, bukan transaksi e-commerce), `price_updated_at`, `media_asset_id`, `is_featured`, `status`, `import_batch_id`.

#### Kelompok F — Media, Galeri, Video, & Dokumen Publik (6 Tabel)

1. **`media_assets`** (Model: `MediaAsset`): Inventori terpusat seluruh unggahan gambar dan dokumen (`original_name`, `stored_name`, `storage_disk` `'public'`/`'private'`, `storage_path`, `mime_type`, `size_bytes`, `visibility`, `alt_text`, `caption`, `uploaded_by`). Helper `publicUrl()` mengembalikan `null` bila `storage_disk !== 'public'` atau `visibility !== 'public'`, dan path relatif portabel `/storage/...` untuk driver `local`.
2. **`gallery_albums`** (Model: `GalleryAlbum`, `SoftDeletes`): Album foto kegiatan (`title`, `slug`, `description`, `category`, `event_date`, `location`, `cover_media_id`, `status`, `published_at`, `created_by`).
3. **`gallery_items`** (Model: `GalleryItem`): Foto di dalam album (`album_id` `cascadeOnDelete`, `media_asset_id`, `caption`, `alt_text`, `photographer_credit`, `sort_order`).
4. **`village_videos`** (Model: `VillageVideo`, `SoftDeletes`): Video desa khusus provider resmi YouTube (`external_url`, `embed_id` diekstrak dan divalidasi 11-karakter oleh `VillageVideo::extractYoutubeId()` dari host `youtube.com`/`youtu.be`/`youtube-nocookie.com`, `thumbnail_media_id`, `duration_seconds`, `is_featured`, `status`). Helper `embedUrl()` memaksa domain ramah privasi `https://www.youtube-nocookie.com/embed/{id}?rel=0`.
5. **`document_categories`** (Model: `DocumentCategory`): Kategori dokumen publik (`peraturan-desa`, `perencanaan-desa`, `laporan-publik`, `surat-edaran`, `peta-profil-resmi`).
6. **`public_documents`** (Model: `PublicDocument`, `SoftDeletes`): Metadata dokumen arsip publik (`category_id`, `media_asset_id`, `title`, `slug` UNIQUE, `document_number`, `description`, `document_year`, `document_date`, `visibility` `'private'`/`'public'`, `is_featured`, `status`, `published_at`, `download_count`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`). Helper `isDownloadableByPublic()` mewajibkan tiga syarat sekaligus: `status === Published`, `visibility === 'public'`, dan `$mediaAsset->storage_disk === 'private'`.

#### Kelompok G — Pipeline Impor & Pelacakan Rollback (4 Tabel)

1. **`import_templates`**: Definisi skema kolom resmi dan contoh baris per `dataset_key` & `template_version`.
2. **`import_batches`**: Catatan batch unggahan file Excel/CSV ke disk `private` (`source_filename`, `source_storage_path`, `uploaded_by`, `committed_by`, `status` `ImportBatchStatus`, `duplicate_policy` `'skip'`/`'update'`, counter `total_rows`, `valid_rows`, `invalid_rows`, `inserted_rows`, `updated_rows`, `skipped_rows`, `mapping_json`, `committed_at`, `rolled_back_at`).
3. **`import_staging_rows`**: Baris mentah dan ternormalisasi per batch (`batch_id`, `row_number`, `raw_data_json`, `normalized_data_json`, `validation_errors_json`, `row_action` `'insert'`/`'update'`/`'skip'`/`'error'`, `row_status` `'valid'`/`'invalid'`), unique pada `(batch_id, row_number)`.
4. **`import_batch_changes`**: Jejak audit per record saat commit (`entity_type`, `entity_id`, `change_type` `'inserted'`/`'updated'`, `before_snapshot_json`, `applied_at`) sebagai basis rollback terkendali.

#### Kelompok H — Pesan Kontak Opsional (1 Tabel)

1. **`contact_messages`** (Model: `ContactMessage`): Menyimpan `sender_name`, `sender_contact`, `subject`, `message` (dibersihkan dengan `strip_tags`), `privacy_consent`, `status` (`unread`/`read`/`replied`/`archived`), `handled_by`, `ip_hash` (SHA-256 IP + `APP_KEY`, tanpa menyimpan IP mentah).

#### Kelompok I — Modul Lanjutan Opsional (6 Tabel, Nonaktif Default)

1. **`budget_reports`** (Model: `BudgetReport`) & **`budget_entries`** (Model: `BudgetEntry`):
   - `budget_reports`: Laporan tahunan APBDes unik per `fiscal_year`, memiliki `title`, `source_note`, `realization_cutoff_date`, `notes`, status editorial (`status`, `rejection_note`, `created_by`, `reviewed_by`, `reviewed_at`, `published_at`).
   - `budget_entries`: Rincian pos per bagian `section` (`BudgetSection`: `revenue`, `expenditure`, `financing`), `category_name`, `budget_amount`, `realized_amount`, `sort_order`, unik pada `(budget_report_id, section, category_name)`.
2. **`village_works`** (Model: `VillageWork`) & **`village_work_updates`** (Model: `VillageWorkUpdate`):
   - `village_works`: Pemantauan proyek/kegiatan pembangunan desa per `fiscal_year`, dapat terhubung ke `budget_report_id` & `administrative_unit_id`, mencakup `sector`, `location_note`, `executor_name`, `funding_source`, `budget_amount`, `realized_amount`, `physical_progress_pct`, `work_status` (`VillageWorkStatus`), tanggal rencana/selesai, `before_media_id`, `after_media_id`, dan status editorial.
   - `village_work_updates`: Log progres berkala (`report_date`, `progress_pct`, `spent_amount`, `summary`, `photo_media_id`, `recorded_by`).
3. **`public_service_guides`** (Model: `PublicServiceGuide`) & **`ppid_information_items`** (Model: `PpidInformationItem`):
   - `public_service_guides`: Panduan prosedur pengurusan layanan loket balai desa (`category` `ServiceGuideCategory`, `summary`, `requirements_json`, `steps_json`, `estimated_duration`, `fee_note`, `service_hours`, `form_document_id` opsional ke `public_documents`, `status`).
   - `ppid_information_items`: Daftar Informasi Publik PPID (`classification` `PpidClassification`, `responsible_unit`, `summary`, `document_id` ke `public_documents` atau `external_url` tervalidasi `http`/`https`/`/`, `published_year`, `status`).

#### Kelompok K — Layanan Pengajuan Surat Online (7 Tabel, `2026_12_11_000001`)

1. **`letter_types`** (`LetterType`): Master 12 jenis surat keterangan & pengantar (`SKD`, `SKTM`, `SKU`, `SKP`, `SKBM`, `SKKL`, `SKKM`, `SPN`, `SKAW`, `SKBN`, `SKRT`, `SPSKCK`), definisi formulir dinamis JSON (`form_schema_json`), flag prioritas & verifikasi khusus.
2. **`letter_requirements`** (`LetterRequirement`): Daftar berkas syarat unggahan per jenis surat (`ktp`, `kk`, dll.) beserta batas ukuran (`max_size_kb`) dan status wajib/opsional.
3. **`letter_templates`** (`LetterTemplate`): Master format penomoran otomatis (`numbering_format`), kop/perihal (`subject_line`), isi HTML dengan placeholder `{{pemohon.*}}`, `{{data.*}}`, `{{desa.*}}`, `{{pejabat.*}}`, `{{surat.*}}`, dan `signatory_title`.
4. **`letter_applications`** (`LetterApplication`): Data pengajuan warga dengan `nik_encrypted`/`kk_encrypted` (`Crypt`), `nik_hash`/`kk_hash` (HMAC), `official_letter_number`, snapshot `rendered_letter_html`, status `LetterApplicationStatus`, dan status notifikasi WhatsApp.
5. **`letter_application_data`** (`LetterApplicationData`): Jawaban formulir dinamis per pengajuan (`value_text` / `value_json` untuk repeater ahli waris), dengan flag `is_sensitive`.
6. **`letter_documents`** (`LetterDocument`): Tautan ke `media_assets` di disk `private` untuk tiap berkas lampiran warga.
7. **`letter_status_histories`** (`LetterStatusHistory`): Riwayat audit keputusan beserta ringkasan payload pesan WhatsApp.

#### Kelompok L — Layanan Pengaduan Masyarakat (2 Tabel, `2026_12_11_000002`)

1. **`village_complaints`** (`VillageComplaint`): Laporan aduan warga (`ticket_code` `ADU-YYYY-NNNNN`), `category` (`ComplaintCategory`), `priority` (`ComplaintPriority`), `reporter_phone_encrypted`, `reporter_phone_last4`, `reporter_phone_hash`, `is_anonymous`, lampiran pelapor & bukti tindak lanjut (`private` disk), `status` (`ComplaintStatus`), `admin_response`, `internal_note`, `rejection_reason`, serta `is_public_summary`.
2. **`village_complaint_logs`** (`VillageComplaintLog`): Log riwayat perubahan status, catatan publik untuk ringkasan, dan catatan internal petugas.

#### Kelompok J — Infrastruktur Framework Laravel (8 Tabel)

Meliputi `users` & `password_reset_tokens` (tabel standar kerangka awal; **tidak dipakai untuk registrasi/login warga**), `sessions` (penyimpanan sesi terautentikasi admin + target invalidasi sesi saat penonaktifan/reset password), `cache` & `cache_locks` (cache situs, profil, & `spatie.permission.cache`), serta `jobs`, `job_batches`, & `failed_jobs`.

---

## 5. Spesifikasi Website Publik & Katalog Rute Publik

Seluruh rute website publik didefinisikan pada grup middleware `public.headers` di [routes/web.php](../routes/web.php). Tidak ada rute yang mewajibkan sesi pengunjung.

### 5.1 Katalog Lengkap Rute Publik (`routes/web.php`)

| Method | URI | Route Name | Controller & Method | Middleware / Catatan Khusus |
|---|---|---|---|---|
| `GET` | `/` | `home` | `Public\HomeController::__invoke` | Cache statis berversi `home.static.v{ver}` (10 menit) |
| `GET` | `/profil` | — | Closure redirect | Mengalihkan (`302`) ke `profil.sejarah` |
| `GET` | `/profil/sejarah` | `profil.sejarah` | `Public\ProfileController::sejarah` | Narasi `VillageHistory` terbit + lini masa `history_milestones` |
| `GET` | `/profil/geografis-demografis` | `profil.geografis` | `Public\ProfileController::geografisDemografis` | Batas 4 arah, hitungan Dusun/RW/RT aktif, & snapshot terbaru |
| `GET` | `/profil/visi-misi` | `profil.visi-misi` | `Public\ProfileController::visiMisi` | Visi-misi periode berjalan (`is_current`) & arsip periode lama |
| `GET` | `/profil/pemerintahan` | `profil.pemerintahan` | `Public\ProfileController::pemerintahan` | Kepala Desa (`KADES`), daftar perangkat aktif terbit, & bagan jabatan |
| `GET` | `/profil/wilayah` | `profil.wilayah` | `Public\ProfileController::wilayah` | Pohon hierarki Dusun → RW → RT beserta tabel ringkas |
| `GET` | `/profil/peta` | `profil.peta` | `Public\ProfileController::peta` | Peta interaktif batas wilayah, daftar POI, & status `module_map_enabled` |
| `GET` | `/informasi` | — | Closure redirect | Mengalihkan (`302`) ke `informasi.berita.index` |
| `GET` | `/informasi/berita` | `informasi.berita.index` | `Public\NewsController::index` | Filter `q`, `kategori`, `tahun` (4 digit), `urutan` (`terbaru`/`terlama`), paginasi 9 |
| `GET` | `/informasi/berita/{slug}` | `informasi.berita.show` | `Public\NewsController::show` | Hanya berita `published` (`published_at <= now()`) + 3 berita terkait |
| `GET` | `/informasi/pengumuman` | `informasi.pengumuman.index` | `Public\AnnouncementController::index` | Filter `prioritas` (`penting`/`info`), prioritas penting di atas, paginasi 10 |
| `GET` | `/informasi/pengumuman/{slug}` | `informasi.pengumuman.show` | `Public\AnnouncementController::show` | Hanya yang masih berada dalam rentang `starts_at`–`ends_at` (`activePublic`) |
| `GET` | `/informasi/agenda` | `informasi.agenda.index` | `Public\EventController::index` | Filter `status` (`upcoming`/`ongoing`/`completed`/`cancelled`), paginasi 10 |
| `GET` | `/informasi/agenda/{slug}` | `informasi.agenda.show` | `Public\EventController::show` | Detail agenda `published` + tautan berita terkait bila ada |
| `GET` | `/statistik` | `statistik.index` | `Public\StatisticsController::index` | Switch periode `?periode={tahun}-{period_key}`, 4 KPI, & 4 dimensi dengan proteksi sel kecil |
| `GET` | `/potensi` | `potensi.index` | `Public\PotentialController::index` | Filter `?kategori={slug}`, paginasi 9 + hingga 6 produk UMKM unggulan |
| `GET` | `/potensi/umkm` | `potensi.umkm.index` | `Public\PotentialController::umkmIndex` | Filter `q`, `kategori`, `dusun`, paginasi 9 (`publishedPublic`) |
| `GET` | `/potensi/umkm/{slug}` | `potensi.umkm.show` | `Public\PotentialController::umkmShow` | Detail UMKM, kontak bersyarat consent, & daftar produk terbit |
| `GET` | `/potensi/produk/{slug}` | `potensi.produk.show` | `Public\PotentialController::productShow` | Detail produk lokal, info kemasan/sertifikasi, harga informatif, & produk se-UMKM |
| `GET` | `/galeri` | `galeri.index` | `Public\GalleryController::index` | Filter `kategori` & `tahun`, paginasi 9 |
| `GET` | `/galeri/video` | `galeri.video` | `Public\GalleryController::videos` | Dideklarasikan **sebelum** `/galeri/{slug}`; menampilkan video unggulan + daftar 9/halaman |
| `GET` | `/galeri/{slug}` | `galeri.show` | `Public\GalleryController::show` | Album detail beserta array `$lightboxItems` aman |
| `GET` | `/dokumen-publik` | `dokumen.index` | `Public\DocumentController::index` | Filter `q`, `kategori`, `tahun`, paginasi 12 (`publishedPublic`) |
| `GET` | `/dokumen-publik/{slug}` | `dokumen.show` | `Public\DocumentController::show` | Metadata dokumen resmi, ukuran file, & penghitung unduhan |
| `GET` | `/dokumen-publik/{slug}/unduh` | `dokumen.unduh` | `Public\DocumentController::download` | `throttle:public-download` (`30/menit`), streaming file dari disk `private`, menaikkan `download_count` |
| `GET` | `/kontak` | `kontak` | `Public\ContactController::show` | Alamat, kontak kedinasan, status jam buka live, peta, & form opsional Turnstile |
| `POST` | `/kontak` | `kontak.store` | `Public\ContactController::store` | `throttle:public-contact` (`3/10 menit`), wajib `module_contact_form_enabled = 1` + Turnstile valid |
| `GET` | `/kebijakan-privasi` | `kebijakan-privasi` | `Public\ContactController::privacyPolicy` | Pernyataan kepatuhan privasi & batasan data portal |
| `GET` | `/pencarian` | `pencarian` | `Public\SearchController::index` | `throttle:public-search` (`20/menit`), wajib `module_search_enabled = 1`, lintas 9 entitas |
| `GET` | `/robots.txt` | `seo.robots` | `Public\SeoController::robots` | `Disallow: /` saat `SEO_ALLOW_INDEXING=false`; mengizinkan publik & memblokir `/admin` saat produksi |
| `GET` | `/sitemap` | `seo.sitemap.page` | `Public\SeoController::sitemapPage` | Halaman peta situs HTML untuk pengunjung |
| `GET` | `/sitemap.xml` | `seo.sitemap` | `Public\SeoController::sitemap` | XML dinamis hanya memuat item `published` & rute modul opsional yang aktif |
| `GET` | `/pembangunan-desa` *(opsional)* | `pembangunan.index` | `Public\DevelopmentController::__invoke` | Aktif hanya jika `module_development_enabled = 1` (jika nonaktif -> HTTP `404`) |
| `GET` | `/pembangunan-desa/realisasi` *(opsional)* | `pembangunan.realisasi` | `Public\DevelopmentController::realisasi` | Filter `tahun`, `status`, `dusun`, ringkasan KPI & paginasi 9 |
| `GET` | `/pembangunan-desa/realisasi/{slug}` *(opsional)* | `pembangunan.realisasi.show` | `Public\DevelopmentController::showWork` | Detail proyek, foto before/after, & log progres lapangan |
| `GET` | `/pembangunan-desa/anggaran` *(opsional)* | `pembangunan.anggaran` | `Public\BudgetTransparencyController::index` | Aktif hanya jika `module_apbdes_enabled = 1` (jika nonaktif -> `404`), cache `budget.public.v{ver}` |
| `GET` | `/layanan-warga` *(opsional)* | `layanan.index` | `Public\ServiceAndPpidController::guides` | Aktif hanya jika `module_service_guide_enabled = 1` (jika nonaktif -> `404`), filter `q` & `kategori` |
| `GET` | `/layanan-warga/{slug}` *(opsional)* | `layanan.show` | `Public\ServiceAndPpidController::showGuide` | Persyaratan dokumen loket, langkah alur, estimasi waktu, biaya, & formulir PDF bila tersedia |
| `GET` | `/ppid` *(opsional)* | `ppid.index` | `Public\ServiceAndPpidController::ppid` | Daftar Informasi Publik PPID dengan filter `klasifikasi` (`periodic`/`immediate`/`everytime`) |
| `GET` | `/pelayanan/pengajuan-surat` | `pelayanan.surat.index` | `Public\LetterApplicationController::index` | Katalog 12 jenis surat online tanpa login (`404` bila `module_letter_submission_enabled = 0`) |
| `GET` | `/pelayanan/pengajuan-surat/{slug}` | `pelayanan.surat.create` | `Public\LetterApplicationController::create` | Formulir pengajuan dinamis (data pemohon, formulir khusus/repeater, & syarat upload) |
| `POST` | `/pelayanan/pengajuan-surat/{slug}` | `pelayanan.surat.store` | `Public\LetterApplicationController::store` | `throttle:letter-submit` (`10/10 menit`), enkripsi NIK/KK, simpan lampiran ke `private`, redirect ke katalog |
| `GET` | `/pelayanan/verifikasi/{verificationCode}` | `pelayanan.surat.verify` | `Public\LetterApplicationController::verify` | Verifikasi keaslian nomor surat resmi yang telah diterbitkan desa |
| `GET` | `/pelayanan/pengaduan` | `pelayanan.pengaduan.index` | `Public\ComplaintController::index` | Formulir aduan warga & papan ringkasan tindak lanjut publik teranonim (`404` bila `module_complaints_enabled = 0`) |
| `POST` | `/pelayanan/pengaduan` | `pelayanan.pengaduan.store` | `Public\ComplaintController::store` | `throttle:complaint-submit` (`6/10 menit`), enkripsi nomor WA, lampiran ke `private`, redirect ke form aduan |

### 5.2 Rincian Perilaku Halaman & Modul Publik

#### A. Beranda (`/` — `HomeController` & `resources/views/pages/home.blade.php`)

Halaman beranda tersusun dalam 8 segmen ritmis dengan latar berselang-seling putih (`#FFFFFF`) dan abu-abu lembut (`#F4F7FA` / `bg-surface-alt`) serta pemisah ornamen botani SVG tipis:

1. **Split Editorial Hero:** Memuat badge resmi pemerintah desa, judul sambutan, deskripsi singkat kecamatan/kabupaten, dua tombol CTA utama (*Jelajahi Profil Desa* & *Lihat Informasi & Berita*), serta foto lanskap hero (`aspect-[16/9]` / `16/10` dengan `fetchpriority="high"`).
2. **Pita Statistik Ringkas:** 4 kartu metrik (`Jumlah Penduduk`, `Kepala Keluarga`, `Luas Wilayah` dalam `km²`, dan rasio `Dusun / RW / RT`) lengkap dengan catatan sumber resmi, label periode, tanggal pembaruan, dan tautan ke `/statistik`.
3. **Sambutan Kepala Desa:** Menampilkan potret resmi Kepala Desa (rasio `3:4`), nama, jabatan, masa jabatan, headline, ringkasan, isi HTML ter-sanitasi dengan aksen garis vertikal `#4699CB`, serta fallback *empty state* bila belum ada sambutan terbit.
4. **Informasi Desa (Berita, Pengumuman, & Agenda):**
   - Blok Berita menampilkan 1 Berita Utama (`featuredNews`, memprioritaskan `is_featured = true` lalu terbaru) di kolom kiri 7/12 dan hingga 4 Berita Terbaru di kolom kanan 5/12.
   - Blok Pengumuman Resmi & Agenda Kegiatan ditampilkan berdampingan (6+6 kolom): pengumuman mengurutkan prioritas `PENTING` di atas `INFO`; agenda menampilkan kalender mini tanggal acara untuk status `upcoming` dan `ongoing`.
5. **Potensi Desa & UMKM Unggulan:** Menggunakan komponen interaktif Alpine.js (`tab: 'semua' | 'umkm' | 'produk' | 'potensi'`) untuk menampilkan hingga 3 UMKM unggulan, 3 produk unggulan, dan 3 potensi desa.
6. **Dokumen Publik Pilihan (+ Ringkasan Pembangunan Opsional):** Menampilkan hingga 4 dokumen unggulan (`is_featured`, terurut berdasarkan tahun terbaru) dengan tombol unduh langsung. Kartu blok *Pembangunan & Perencanaan Desa* hanya muncul jika `module_development_enabled` atau `module_apbdes_enabled` diaktifkan.
7. **Galeri Dokumentasi Kegiatan:** Grid asimetris 1 album utama di kiri + hingga 4 album sekunder di kanan, plus tautan ke halaman *Video Desa*.
8. **Lokasi & Kontak Kantor Desa:** Ringkasan alamat, komponen jam pelayanan langsung (`x-ui.office-hours-status`), daftar 4 batas wilayah desa, serta peta Leaflet dengan mode `deferUntilClick="true"` agar beranda tidak mengunduh tile peta sebelum pengguna berinteraksi.

#### B. Modul Profil Desa (`/profil/*`)

- **Sejarah Desa:** Mengambil `VillageHistory` terbit paling baru bersama daftar `HistoryMilestone` berstatus `Published` yang diurutkan menaik sesuai `sort_order`.
- **Geografis & Demografis:** Menggabungkan batas mata angin (`north`, `south`, `east`, `west`), rekap jumlah Dusun, RW, dan RT aktif, luas wilayah `area_km2`, serta tautan ringkasan demografi terbaru.
- **Visi & Misi:** Menampilkan `VillageVision` aktif (`is_current = true`) beserta daftar misi terurut serta daftar arsip periode visi-misi sebelumnya (`Archived`).
- **Pemerintahan & Perangkat:** Otomatis memisahkan entri Kepala Desa (berdasarkan `position_code === 'KADES'` atau nama jabatan mengandung `"kepala desa"`) sebagai figur utama dari daftar perangkat desa lain dan bagan `OrganizationalPosition`.
- **Wilayah Administratif:** Menyajikan relasi pohon bertingkat `Dusun -> RW -> RT` beserta tabel unit administratif. Nama kepala dusun/RW/RT hanya tampil ke publik bila flag `head_name_public = true`.
- **Peta Desa:** Halaman khusus peta penuh (`VillageMap`) yang menampilkan batas wilayah Kemendagri (`32.16.05.2003`) dan daftar kartu seluruh titik lokasi penting (*Interest Points*).

#### C. Modul Statistik Agregat (`/statistik`)

- Mendukung pemilihan periode historis lewat parameter query `?periode={period_year}-{period_key}` tanpa menghapus atau menimpa data tahun sebelumnya.
- Menampilkan 4 kartu KPI (`Total Penduduk`, `Kepala Keluarga`, `Laki-laki` + persentase, `Perempuan` + persentase).
- Merender 4 dimensi rincian dari `DemographicDimension`:
  - `age_group` (Horizontal Bar Chart)
  - `education` (Vertical Bar Chart)
  - `occupation` (Doughnut Chart)
  - `region` (Tabel Distribusi Wilayah)
- Setiap dimensi grafik dilengkapi tombol toggle `Lihat Tabel` / `Lihat Grafik` untuk aksesibilitas dan pembacaan angka eksak, dan seluruh baris melewati `PublicStatisticsDisclosureService::disclose()` sebelum dikirim ke view.

#### D. Modul Potensi & Direktori UMKM (`/potensi/*`)

- Direktori UMKM (`/potensi/umkm`) hanya menampilkan usaha yang berstatus `Published` **dan** `is_active = true` (`scopePublishedPublic`).
- Halaman detail UMKM (`/potensi/umkm/{slug}`) hanya merender tombol/nomor telepon dan tautan WhatsApp (`https://wa.me/62...`) apabila `public_contact_consent = true` dan `public_phone` terisi.
- Halaman detail produk (`/potensi/produk/{slug}`) menolak akses (`404`) bila produk tidak berstatus `Published` **atau** usaha induknya tidak `publishedPublic`. Harga ditampilkan sebagai teks (`price_label`, mis. `Rp 15.000`) tanpa alur checkout.

#### E. Galeri Foto, Video YouTube Privasi, & Dokumen Publik

- **Galeri Foto:** Mendukung filter kategori dan tahun; halaman detail album menyiapkan array JSON `$lightboxItems` berisi URL media publik, `alt_text`, `caption`, dan kredit fotografer.
- **Video Desa:** Menggunakan `https://www.youtube-nocookie.com/embed/{embed_id}?rel=0` (mode privasi tanpa cookie pelacakan standar YouTube) dan thumbnail dari `MediaAsset` lokal atau fallback `https://i.ytimg.com/vi/{embed_id}/hqdefault.jpg`.
- **Dokumen Publik:** Detail dokumen memeriksa `isDownloadableByPublic()`. Proses unduh di `DocumentController::download()` menambah `download_count`, membaca berkas dari disk `private`, menamai ulang unduhan sesuai `slug`, dan menyertakan header `X-Content-Type-Options: nosniff` serta `X-Robots-Tag: noindex, nofollow`.

#### F. Pencarian Lintas Modul & SEO (`/pencarian`, `/robots.txt`, `/sitemap.xml`)

- `SearchController::index()` membaca query `q`, memotong maksimal 100 karakter, lalu menghapus karakter wildcard SQL (`%`, `_`, `\`) menjadi `$searchableText`. Bila `$searchableText` kurang dari 2 karakter (termasuk input wildcard murni seperti `%%%%`), pencarian tidak dieksekusi sehingga mencegah pemindaian seluruh tabel.
- Pencarian memeriksa 7 entitas inti (`NewsPost`, `Announcement`, `Event`, `BusinessProfile`, `BusinessProduct`, `VillagePotential`, `PublicDocument`) ditambah 2 entitas opsional (`PublicServiceGuide`, `PpidInformationItem`) hanya saat `module_service_guide_enabled` aktif.
- Seluruh halaman publik memakai tag `<link rel="canonical" href="{{ url()->current() }}">` (mengabaikan parameter query string paginasi/filter agar tidak terjadi duplikasi indeks) dan `<meta name="robots" content="noindex, nofollow">` otomatis saat `SEO_ALLOW_INDEXING=false` atau pada halaman pratinjau/pencarian.

#### G. Modul Lanjutan Opsional Publik

1. **Pembangunan Desa & Realisasi (`/pembangunan-desa`, `/pembangunan-desa/realisasi`):** Menampilkan prioritas RPJMDes berjalan, berita kategori `pembangunan-desa`, dokumen kategori perencanaan/peraturan/laporan, daftar proyek fisik (`VillageWork`) lengkap dengan filter tahun/status/dusun, ringkasan agregat rata-rata progres fisik dan total serapan dana, foto sebelum/sesudah, serta linimasa progres.
2. **Transparansi APBDes (`/pembangunan-desa/anggaran`):** Menyajikan 4 kartu KPI (`Pendapatan`, `Belanja`, `Surplus / Defisit`, `Pembiayaan Netto`), selector tahun anggaran, grafik donat SVG sumber pendapatan, progress bar belanja per bidang, serta rincian tabel anggaran vs realisasi (`persentase serapan`).
3. **Panduan Layanan Surat & Portal PPID (`/layanan-warga`, `/ppid`):** Menyajikan checklist dokumen syarat pengurusan administrasi loket desa, estimasi durasi, catatan biaya (mis. gratis/sesuai perda), serta Daftar Informasi Publik PPID yang dipilah menurut klasifikasi *Informasi Berkala*, *Informasi Serta-Merta*, dan *Tersedia Setiap Saat*.

---

## 6. Dashboard Admin CMS, Autentikasi, RBAC, & Alur Editorial

Area pengelolaan internal ditempatkan di bawah prefix `/admin` (`admin.*`), dibungkus middleware `admin.headers`, dan seluruh rute di dalamnya (kecuali login/reset password) mewajibkan `['auth:admin', 'admin.active']` serta `permission:...` sesuai modulnya.

### 6.1 Autentikasi Admin, Proteksi Akun, & Session Management

- **Guard Terpisah:** Guard `admin` menggunakan provider `admin_users` (`App\Models\AdminUser`) dengan driver sesi `database`.
- **Login & Throttle (`AuthController` + `LoginRequest`):**
  - Endpoint `POST /admin/login` dilindungi `throttle:admin-login` (maksimal **5 percobaan per menit** per kombinasi `username|ip`).
  - Setiap kegagalan login (`login_failed`), penolakan akun nonaktif (`login_blocked_inactive`), keberhasilan login (`login_success`), dan logout (`logout`) dicatat ke tabel `audit_logs`.
  - Akun dengan `is_active = false` ditolak saat login maupun pada request berikutnya oleh middleware `EnsureAdminIsActive` (`admin.active`), yang segera memanggil logout, invalidasi sesi, dan regenerasi token CSRF.
- **Kebijakan Password & Reset Password:**
  - Pembuatan akun admin baru (`SaveAdminUserRequest`), perubahan password admin, dan reset password (`AuthController::resetPassword`) semuanya mewajibkan kompleksitas `Password::min(10)->mixedCase()->numbers()->symbols()` (minimal 10 karakter, huruf besar + huruf kecil + angka + simbol).
  - Saat akun dinonaktifkan atau password akun diubah/di-reset ketika `SESSION_DRIVER=database`, sistem langsung menghapus seluruh baris sesi milik akun tersebut di tabel `sessions` (`WHERE user_id = $admin->id`) sehingga token sesi lama di perangkat lain otomatis terputus.
  - Endpoint lupa password (`sendResetLink`) selalu mengembalikan pesan status generik agar penyerang tidak dapat melakukan enumerasi alamat email admin.

### 6.2 Katalog Lengkap Rute Admin (`/admin/*`)

| Grup Rute (`prefix`) | Controller | Route Names Utama | Permission Guard (`middleware`) |
|---|---|---|---|
| `/admin/login`, `/admin/forgot-password`, `/admin/reset-password` | `AuthController` | `admin.login`, `admin.login.attempt`, `admin.password.*` | `guest:admin` + `throttle:admin-login` |
| `/admin`, `/admin/logout` | `DashboardController`, `AuthController` | `admin.dashboard`, `admin.logout` | `auth:admin`, `admin.active` |
| `/admin/profil`, `/admin/sejarah`, `/admin/visi-misi` | `ProfileManagementController` | `admin.profil.*`, `admin.sejarah.*`, `admin.visi-misi.*` | `village_profile.manage` |
| `/admin/sambutan` | `ProfileManagementController` | `admin.sambutan.{index,create,store,edit,update,review}` | `greetings.manage` / `greetings.publish` |
| `/admin/perangkat` | `OfficialController` | `admin.perangkat.{index,positions.store,store,update}` | `officials.manage` |
| `/admin/wilayah` | `RegionController` | `admin.wilayah.{index,units.store,units.update,boundaries.update}` | `regions.manage` |
| `/admin/kontak` | `ContactMessageController` | `admin.kontak.{index,status}` | `contact_messages.view` / `contact_messages.manage` |
| `/admin/berita`, `/admin/berita/kategori` | `NewsController`, `NewsCategoryController`, `Public\NewsController@preview` | `admin.berita.*`, `admin.berita.kategori.*` | `news.{view,create,update,review,publish,archive}` |
| `/admin/pengumuman` | `AnnouncementController` | `admin.pengumuman.*` | `announcements.manage` / `announcements.publish` |
| `/admin/agenda` | `EventController` | `admin.agenda.*` | `events.manage` |
| `/admin/statistik` | `StatisticsController` | `admin.statistik.{index,create,store,edit,update,review,breakdowns.*}` | `statistics.{view,create,update,review,publish}` |
| `/admin/anggaran` | `BudgetController` | `admin.anggaran.{index,create,store,edit,update,review,entries.*}` | `budgets.{view,create,update,review,publish}` |
| `/admin/proyek-pembangunan` | `DevelopmentWorkController` | `admin.pembangunan.{index,create,store,edit,update,review,updates.*}` | `works.{view,create,update,review,publish}` |
| `/admin/layanan-warga` | `ServiceGuideController` | `admin.layanan.*` | `services.{view,manage,publish}` |
| `/admin/ppid` | `PpidController` | `admin.ppid.*` | `services.{view,manage,publish}` |
| `/admin/potensi` | `PotentialController` | `admin.potensi.*` | `potential.manage` |
| `/admin/umkm` | `UmkmController` | `admin.umkm.{index,create,store,edit,update,review,produk.*}` | `umkm.manage` / `umkm.publish` |
| `/admin/impor` | `ImportController` | `admin.impor.{index,template,upload,mapping,validate,preview,errors,commit,rollback,cancel}` | `imports.{view,create,preview,commit,rollback}` |
| `/admin/galeri` | `GalleryController` | `admin.galeri.{index,create,store,edit,update,destroy,items.*}` | `gallery.manage` |
| `/admin/video` | `VideoController` | `admin.video.*` | `videos.manage` |
| `/admin/dokumen` | `DocumentController` | `admin.dokumen.{index,create,store,edit,update,review,unduh}` | `documents.{view,upload,review,publish,archive}` |
| `/admin/surat` | `LetterManagementController` | `admin.surat.{index,show,process,cetak,notify-wa,dokumen.download,templates.*}` | `letters.{view,verify,approve,templates}` |
| `/admin/pengaduan` | `ComplaintManagementController` | `admin.pengaduan.{index,show,update,dokumen.download}` | `complaints.{view,manage,publish}` |
| `/admin/pengguna` | `UserManagementController` | `admin.pengguna.{index,store,edit,update}` | `users.manage` (+ guard Super Admin) |
| `/admin/peran` | `RoleManagementController` | `admin.peran.{index,store,update,permissions.update,destroy}` | `roles.manage` / `permissions.manage` |
| `/admin/pengaturan` | `SettingAndAuditController` | `admin.pengaturan.{edit,update}` | `settings.manage` |
| `/admin/audit-log` | `SettingAndAuditController` | `admin.audit-log.index` | `audit_logs.view` |

### 6.3 Matriks Role & Permission (`RoleAndPermissionSeeder`)

Sistem mendefinisikan **65 permission granular** pada guard `admin` dan **4 role bawaan sistem** (yang dilindungi dari perubahan nama atau penghapusan oleh `RoleManagementController`):

#### Pembagian Tanggung Jawab 4 Role Bawaan

| Role | Super Admin | Admin Desa | Editor | Operator Data |
|---|---|---|---|---|
| **Mekanisme Bypass** | `Gate::before` mengembalikan `true` untuk seluruh ability | Hanya sesuai permission terdaftar | Hanya sesuai permission terdaftar | Hanya sesuai permission terdaftar |
| **Profil, Sejarah, Visi-Misi, Perangkat, Wilayah** | Penuh | `village_profile.manage`, `greetings.manage`, `officials.manage`, `regions.manage` | `greetings.manage`, `greetings.publish` | `regions.manage` |
| **Berita, Pengumuman, Agenda** | Penuh | `news.{view,create,update}`, `announcements.manage`, `events.manage` | `news.{view,review,publish,archive}`, `announcements.{manage,publish}` | — |
| **Statistik Agregat** | Penuh | — | `statistics.{view,review,publish}` | `statistics.{view,create,update}` |
| **APBDes & Pembangunan (Opsional)** | Penuh | `budgets.{view,create,update}`, `works.{view,create,update}` | `budgets.{view,review,publish}`, `works.{view,review,publish}` | `budgets.{view,create,update}`, `works.{view,create,update}` |
| **Potensi & UMKM** | Penuh | `potential.manage`, `umkm.manage` | `umkm.{manage,publish}` | `potential.manage`, `umkm.manage` |
| **Galeri, Video, Media, Dokumen** | Penuh | `gallery.manage`, `videos.manage`, `media.upload`, `documents.{view,upload}` | `documents.{view,review,publish,archive}` | — |
| **Impor Excel/CSV** | Penuh | — | — | `imports.{view,create,preview,commit}` |
| **Layanan Warga, PPID, & Pesan Kontak** | Penuh | `services.{view,manage}`, `contact_messages.{view,manage}` | `services.{view,manage,publish}` | — |
| **Pengajuan Surat Online (12 Surat)** | Penuh | `letters.{view,verify,approve}` | `letters.{view,verify,approve,templates}` | `letters.{view,verify}` |
| **Pengaduan Masyarakat** | Penuh | `complaints.{view,manage}` | `complaints.{view,manage,publish}` | `complaints.view` |
| **Pengguna, Role, Pengaturan, Audit Log** | `users.manage`, `roles.manage`, `permissions.manage`, `settings.manage`, `audit_logs.view` | — | — | — |

#### Daftar Lengkap 65 Permission Sistem

1. **Profil & Kelembagaan (5):** `village_profile.manage`, `greetings.manage`, `greetings.publish`, `officials.manage`, `regions.manage`
2. **Berita, Pengumuman, Agenda (9):** `news.view`, `news.create`, `news.update`, `news.review`, `news.publish`, `news.archive`, `announcements.manage`, `announcements.publish`, `events.manage`
3. **Statistik Agregat (5):** `statistics.view`, `statistics.create`, `statistics.update`, `statistics.review`, `statistics.publish`
4. **Transparansi APBDes (5):** `budgets.view`, `budgets.create`, `budgets.update`, `budgets.review`, `budgets.publish`
5. **Realisasi Pembangunan (5):** `works.view`, `works.create`, `works.update`, `works.review`, `works.publish`
6. **Potensi & UMKM (3):** `potential.manage`, `umkm.manage`, `umkm.publish`
7. **Galeri, Video, & Media (4):** `gallery.manage`, `videos.manage`, `media.upload`, `media.delete`
8. **Dokumen Publik (5):** `documents.view`, `documents.upload`, `documents.review`, `documents.publish`, `documents.archive`
9. **Impor Data (5):** `imports.view`, `imports.create`, `imports.preview`, `imports.commit`, `imports.rollback`
10. **Administrasi Sistem (5):** `users.manage`, `roles.manage`, `permissions.manage`, `settings.manage`, `audit_logs.view`
11. **Pesan Kontak (2):** `contact_messages.view`, `contact_messages.manage`
12. **Layanan Warga & PPID (3):** `services.view`, `services.manage`, `services.publish`
13. **Pengajuan Surat Online (4):** `letters.view`, `letters.verify`, `letters.approve`, `letters.templates`
14. **Pengaduan Masyarakat (3):** `complaints.view`, `complaints.manage`, `complaints.publish`

#### Manajemen Role Kustom & Proteksi Eskalasi Hak Akses

- Melalui `/admin/peran`, `Super Admin` dapat membuat role baru di luar 4 role bawaan dan mencentang permission pada matriks per kelompok domain. Role bawaan tidak dapat diganti namanya ataupun dihapus, dan `Super Admin` tidak dapat dibatasi permission-nya melalui antarmuka web (`RoleManagementController::syncPermissions()`).
- Jika seorang admin selain `Super Admin` diberi role kustom berizin `users.manage`, `SaveAdminUserRequest` dan `UserManagementController::update()` memblokir pemberian role `Super Admin` serta memblokir penyuntingan akun `Super Admin` eksisting (`HTTP 403`). Admin yang sedang login juga dicegah menonaktifkan akunnya sendiri.

### 6.4 Alur Kerja Editorial (`ContentWorkflowService`) & Proteksi Entitas Anak

Seluruh modul publikasi sensitif/redaksional (`village_greetings`, `news_posts`, `announcements`, `demographic_snapshots`, `budget_reports`, `village_works`, `public_service_guides`, `ppid_information_items`, `business_profiles`, `business_products`, `public_documents`) tunduk pada `ContentWorkflowService`.

```mermaid
stateDiagram-v2
    [*] --> Draft : Buat Draf Baru
    Draft --> PendingReview : Ajukan Review\n(atau non-publisher memilih Terbit)
    Draft --> Published : Publish langsung\n(hanya jika punya *.publish)
    PendingReview --> Published : Review Approve\n(memerlukan *.publish)
    PendingReview --> Rejected : Review Reject + catatan\n(memerlukan *.review / *.publish)
    Rejected --> PendingReview : Perbaiki & Ajukan Ulang
    Published --> Archived : Review Archive / Update Archived\n(memerlukan *.publish)
    Archived --> PendingReview : Ajukan Terbit Ulang
```

Aturan pengamanan alur kerja yang diterapkan di controller dan service:

1. **Penurunan Status Otomatis (`resolveTargetStatus`):** Jika aktor tidak memiliki izin `*.publish` tetapi mengirim payload `workflow_action = publish`, sistem otomatis menurunkannya menjadi `ContentStatus::PendingReview`. Jika ia memilih `archived` tanpa izin `*.publish`, status dikembalikan ke `Draft`.
2. **Isolasi Visibilitas Dokumen (`Admin\DocumentController`):** Nilai `visibility = 'public'` hanya dapat disimpan jika aktor memegang `documents.publish` dan status akhir `Published`; selama masih `Draft`/`PendingReview`/`Rejected`/`Archived`, `visibility` dipaksa `'private'`.
3. **Penguncian Mutasi Entitas Anak (`VULN-01` Remediation):** Ketika entitas induk berstatus `Published`, aktor yang tidak memiliki permission `*.publish` diblokir (`HTTP 403`) dari menambah, mengubah, atau menghapus entitas anak di bawahnya:
   - `UmkmController::storeProduct()` & `destroyProduct()` memeriksa izin `umkm.publish` saat `BusinessProfile` induk sudah `Published`, dan status produk baru diselesaikan lewat `ContentWorkflowService`.
   - `BudgetController::ensureCanMutateEntries()` mewajibkan `budgets.publish` pada `storeEntry`, `updateEntry`, dan `destroyEntry` bila `BudgetReport` sudah `Published`.
   - `StatisticsController::ensureCanMutateBreakdowns()` mewajibkan `statistics.publish` pada `storeBreakdown`, `updateBreakdown`, dan `destroyBreakdown` bila `DemographicSnapshot` sudah `Published`.
   - `DevelopmentWorkController::ensureCanMutateUpdates()` mewajibkan `works.publish` pada `storeUpdate` dan `destroyUpdate` bila `VillageWork` sudah `Published`.

---

## 7. Pipeline Impor Spreadsheet (`.xlsx` / `.csv`), Validasi, & Rollback

Pipeline impor massal pada `/admin/impor` memisahkan proses unggah file mentah dari penulisan database produksi melalui 5 tahapan terstruktur agar aman terhadap kesalahan manusia, duplikasi data, dan kebocoran data pribadi.

```mermaid
flowchart LR
    T["1. Unduh Template\nOfficialTemplateExporter\n(.xlsx / CSV UTF-8 BOM)"]
    U["2. Unggah & Stage\nSpreadsheetImportReader\n(MIME finfo, <=2MB, <=2000 baris,\nblokir 17 header UU PDP)"]
    M["3. Mapping Kolom\nImportController::mapping\n(Auto-match & sinonim Indonesia)"]
    V["4. Validasi & Preview\nDatasetValidatorService\n(Cek duplikasi, FK, format tanggal,\nekspor galat CSV)"]
    C["5a. Commit Transaksional\nImportCommitService\n(Tulis chunk + catat before_snapshot\n+ status PendingReview)"]
    R["5b. Rollback Terkendali\nImportRollbackService\n(Tolak jika sudah Published / diubah)"]

    T --> U --> M --> V --> C
    C -. jika batal/revisi .-> R
```

### 7.1 Katalog 7 Dataset Resmi (`ImportDatasetKey` & `ImportTemplateSeeder`)

| Dataset Key | Tabel Target | Kolom Wajib Template | Boleh `update` Duplikat? | Status Awal Hasil Commit |
|---|---|---|---|---|
| `demographic_snapshots` | `demographic_snapshots` | `tahun`, `periode`, `tanggal_data`, `sumber` (+ opsional `total_penduduk`, `laki_laki`, `perempuan`, `jumlah_kk`, `catatan_indikator`) | **Tidak** (`allowsUpdateDuplicate() = false`; periode lama tidak boleh ditimpa) | `pending_review` |
| `demographic_breakdowns` | `demographic_breakdowns` | `tahun`, `periode`, `dimensi`, `kategori`, `jumlah` (+ opsional `kode_wilayah`, `urutan`) | Ya (`skip` / `update`) | Mengikuti snapshot induk |
| `administrative_units` | `administrative_units` | `jenis_wilayah` (`DUSUN`/`RW`/`RT`), `kode`, `nama` (+ `kode_induk` wajib utk RW/RT, `nama_kepala_wilayah`, `publikasikan_nama_kepala`, `urutan`) | Ya (`skip` / `update`) | `is_active = true` |
| `village_officials` | `village_officials` | `nama`, `kode_jabatan` (+ `periode_mulai`, `periode_selesai`, `urutan_tampil`) | Ya (`skip` / `update`) | `pending_review` |
| `business_profiles` | `business_profiles` | `nama_usaha`, `kategori`, `nama_pemilik`, `kode_dusun`, `izin_kontak_publik` (+ `kode_usaha`, `deskripsi`, `kontak_bisnis`, `catatan_izin`) | Ya (`skip` / `update`) | `pending_review` |
| `business_products` | `business_products` | `kode_atau_nama_usaha`, `nama_produk` (+ `deskripsi`, `kemasan`, `sertifikasi`, `harga_label`, `unggulan`) | Ya (`skip` / `update`) | `pending_review` |
| `village_potentials` | `village_potentials` | `nama`, `kategori`, `deskripsi`, `sumber` (+ `lokasi`, `unggulan`) | Ya (`skip` / `update`) | `pending_review` |

### 7.2 Guardrail Parsing, Validasi, & Keamanan Spreadsheet

1. **Penyaringan Ekstensi & MIME (`SpreadsheetImportReader`):**
   - Hanya mengizinkan `.xlsx` dan `.csv` UTF-8; menolak format biner `.xls` maupun file bermakro `.xlsm`.
   - Memverifikasi tipe MIME riil berkas dengan `finfo(FILEINFO_MIME_TYPE)`.
   - Untuk `.xlsx`, `assertSafeXlsxArchive()` memindai seluruh entri ZIP untuk mencegah traversal `..` serta membatasi ukuran dekompresi total maksimal **25 MB** guna menahan serangan *Zip bomb* / XML expansion.
   - Membatasi file maksimal **5 worksheet**, ukuran berkas **2048 KB** (`IMPORT_MAX_FILE_KB`), maksimal **2000 baris data** (`IMPORT_MAX_ROWS`), dan membaca dengan filter baris `PhpSpreadsheet` per chunk **200 baris** (`IMPORT_CHUNK_SIZE`).
2. **Pemblokiran Otomatis Header Pribadi UU PDP (`config/desa.php`):**
   - Setiap nama kolom di baris 1 dinormalisasi menjadi `snake_case` dan dicocokkan dengan 17 header terlarang: `nik`, `no_nik`, `nomor_nik`, `kk`, `no_kk`, `nomor_kk`, `ktp`, `no_ktp`, `foto_ktp`, `tanggal_lahir`, `tgl_lahir`, `tempat_lahir`, `alamat_rumah`, `alamat_pribadi`, `nama_ibu_kandung`, `penerima_bansos`, dan `dtks`. Bila ditemukan satu saja, file langsung ditolak dan dihapus dari disk `private`.
3. **Pemetaan Kolom Fleksibel & Validasi Baris (`DatasetValidatorService`):**
   - Tahap `/mapping` otomatis mencocokkan nama header dengan sinonim Indonesia umum (misalnya `jumlah_jiwa` -> `total_penduduk`, `kelompok umur` -> `age_group`, `mata pencaharian` -> `occupation`, `sebaran wilayah` -> `region`).
   - Memvalidasi konsistensi matematis (`laki_laki + perempuan <= total_penduduk`), angka serial tanggal Excel (rentang 20.000–100.000) serta format `d/m/Y`, `d-m-Y`, `Y/m/d`, `Y-m-d`, referensi kode unit induk hierarki (`RW` induknya `DUSUN`, `RT` induknya `RW`, termasuk unit baru dalam file yang sama lewat `$pendingUnits`), serta mendeteksi duplikasi kunci di dalam file yang sama.
   - Pada `business_profiles`, nomor `kontak_bisnis` dibuang otomatis (`null`) saat `izin_kontak_publik` bernilai `tidak`.
   - Baris invalid tidak menghentikan pratinjau; pengguna dapat mengunduh `laporan_galat_batch_{id}.csv` untuk memperbaiki data.
4. **Proteksi CSV Formula Injection (`escapeSpreadsheetCell`):**
   - Seluruh sel contoh template dan laporan galat CSV yang berawalan karakter `=`, `+`, `-`, atau `@` diawali petik tunggal (`'`) saat ekspor agar tidak dieksekusi sebagai rumus berbahaya oleh Microsoft Excel/LibreOffice Calc.
5. **Commit Transaksional & Rollback Terkendali (`ImportCommitService` & `ImportRollbackService`):**
   - Commit hanya diizinkan bila status batch adalah `preview` dan `invalid_rows === 0`.
   - Setiap baris yang masuk dicatat ke `import_batch_changes` beserta `before_snapshot_json` sebelum pembaruan dan `applied_at`.
   - Rollback berjalan terbalik berdasarkan `id` menurun di dalam transaksi database, dan **otomatis menolak** jika salah satu record sudah berstatus `Published` (harus ditarik ke `Archived` terlebih dahulu) atau telah disunting secara manual lebih dari 1 detik setelah `applied_at`.

---

## 8. Arsitektur Keamanan, Privasi Data, & Manajemen Media

Portal menerapkan pertahanan berlapis (*defense-in-depth*) pada level HTTP header, autentikasi & sesi, sanitasi input/output, pembatasan privasi statistik, serta isolasi penyimpanan berkas.

### 8.1 HTTP Security Headers & Content-Security-Policy (CSP)

Dua middleware khusus dipisah untuk area publik dan area dashboard internal:

| Aspek Header / Kebijakan | `PublicSecurityHeaders` (`public.headers`) | `AdminSecurityHeaders` (`admin.headers`) |
|---|---|---|
| **`X-Frame-Options`** | `SAMEORIGIN` | `DENY` (mencegah klikjacking total pada dashboard) |
| **`X-Content-Type-Options`** | `nosniff` | `nosniff` |
| **`Referrer-Policy`** | `strict-origin-when-cross-origin` | `strict-origin-when-cross-origin` |
| **`Cross-Origin-Opener-Policy`** | `same-origin` | `same-origin` |
| **`Cross-Origin-Resource-Policy`** | `same-origin` | `same-origin` |
| **`Permissions-Policy`** | `camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()` | Sama seperti publik (memblokir seluruh sensor & API sensitif browser) |
| **`X-Robots-Tag`** | `noindex, nofollow` bila `SEO_ALLOW_INDEXING=false` | Selalu `noindex, nofollow` |
| **`Cache-Control` & `Pragma`** | Cacheable sesuai rute / static asset | `no-store, no-cache, must-revalidate, private` & `Pragma: no-cache` (kecuali respons `Content-Disposition` unduhan) |
| **`Strict-Transport-Security`** | `max-age=31536000; includeSubDomains; preload` saat `APP_ENV=production` dan HTTPS | Sama seperti publik |
| **Kompresi Gzip Server-Side** | Aktif (`gzencode(..., 6)`) untuk `text/*`, `application/xml`, `application/json` >= 1024 byte bila bukan unit test dan klien mengirim `Accept-Encoding: gzip` | Tidak diterapkan di middleware admin |

#### Konfigurasi Directive `Content-Security-Policy`

Kedua middleware membangkitkan CSP nonce unik per request via `Vite::useCspNonce()`:

- **Publik (`PublicSecurityHeaders`):**
  - `default-src 'self'`, `base-uri 'self'`, `object-src 'none'`, `frame-ancestors 'self'`, `form-action 'self'`.
  - `img-src`: `'self' data: https://*.tile.openstreetmap.org https://server.arcgisonline.com https://unpkg.com https://i.ytimg.com` (eksplisit hanya tile peta OSM/Esri, aset marker Leaflet, dan thumbnail YouTube; tidak mengizinkan wildcard `https:`).
  - `font-src`: `'self' data:` (seluruh font WOFF2 dimuat lokal dari `public/fonts/`).
  - `style-src`: `'self' 'unsafe-inline' https://unpkg.com`.
  - `script-src`: `'self' 'nonce-{nonce}' 'unsafe-eval' https://challenges.cloudflare.com https://unpkg.com` (tidak memakai `'unsafe-inline'`).
  - `connect-src`: `'self' https://challenges.cloudflare.com`.
  - `frame-src`: dibatasi eksplisit ke `challenges.cloudflare.com`, `www.youtube-nocookie.com`, `www.youtube.com`, dan `www.openstreetmap.{org,fr,de}`.
  - `upgrade-insecure-requests`: ditambahkan bila `APP_ENV=production` atau `$request->isSecure()`.
- **Admin (`AdminSecurityHeaders`):**
  - Lebih ketat: `frame-ancestors 'none'`, `img-src 'self' data:`, `font-src 'self' data:`, `style-src 'self' 'unsafe-inline'`, `script-src 'self' 'nonce-{nonce}' 'unsafe-eval'`, `connect-src 'self'` tanpa origin pihak ketiga.

> **Catatan Arsitektur `'unsafe-eval'` pada CSP:** Directive `'unsafe-eval'` masih dipertahankan pada `script-src` karena aplikasi menggunakan paket standar `alpinejs` (`^3.17.5`) yang mengevaluasi ekspresi inline (`x-data`, `@click`, `x-show`) di template Blade. Penghapusan `'unsafe-eval'` di masa depan mensyaratkan migrasi ke build `@alpinejs/csp` disertai konversi directive inline menjadi komponen `Alpine.data(...)`.

### 8.2 Sanitasi HTML (Anti-XSS) & Validasi URL Eksternal

1. **Sanitize-on-Write (`HtmlSanitizerService` + [config/purifier.php](../config/purifier.php)):**
   - Konten teks kaya (*Sambutan Kepala Desa*, *Sejarah Desa*, *Berita*, *Pengumuman*, *Agenda*, dan *Deskripsi Proyek Pembangunan*) disanitasi sebelum disimpan menggunakan profil `editorial` `HTMLPurifier`.
   - Tag yang diizinkan hanya: `h2, h3, h4, p, br, strong, b, em, i, u, blockquote, ul, ol, li, a[href|title|target|rel], table, thead, tbody, tr, th, td`.
   - Properti CSS inline dinonaktifkan (`CSS.AllowedProperties = ''`), skema tautan dibatasi ke `http`, `https`, dan `mailto`, `target` dibatasi ke `_blank`, serta tautan eksternal otomatis diberi `rel="nofollow"` (`HTML.Nofollow = true`). Tag `<script>`, `<iframe>`, `onerror`, atau `javascript:` dihapus bersih.
2. **Validasi URL Eksternal & Protocol-Relative (`//`):**
   - `SavePpidItemRequest` memvalidasi `external_url` hanya boleh berupa URL `http`/`https` (`FILTER_VALIDATE_URL`) atau path internal diawali satu garis miring `/`, sambil menolak `//` (protocol-relative open redirect) dan backslash `\`.
   - `UpdateVillageProfileRequest` memvalidasi `social_instagram`, `social_facebook`, dan `social_youtube` dengan aturan `url:http,https`.
   - Blade view pada [ppid.blade.php](../resources/views/pages/layanan/ppid.blade.php) dan [kontak.blade.php](../resources/views/pages/kontak.blade.php) melakukan pengecekan ulang skema saat render (*defense-in-depth*).
   - `SaveVillageVideoRequest` & `VillageVideo::extractYoutubeId()` hanya menerima URL valid dari host `youtube.com`, `www.youtube.com`, `m.youtube.com`, `youtu.be`, atau `www.youtube-nocookie.com` dengan ID tepat 11 karakter alfanumerik/`_`/`-`.
3. **Mitigasi Query `LIKE` Wildcard & DOM Sink:**
   - `SearchController`, `Public\NewsController`, dan `Public\DocumentController` membatasi panjang kata kunci pencarian hingga 100 karakter serta menghapus karakter `%`, `_`, dan `\` sebelum membentuk pola `LIKE`. Input wildcard murni (mis. `%%%%`) otomatis diabaikan.
   - Komponen peta [village-map.blade.php](../resources/views/components/map/village-map.blade.php) membentuk konten popup GeoJSON, POI, maupun fallback marker dengan `document.createElement(...)` dan `.textContent` agar tidak mengeksekusi string judul sebagai HTML DOM.

### 8.3 Perlindungan Privasi Statistik Agregat (`PublicStatisticsDisclosureService`)

Untuk mencegah *re-identification* atau deduksi jumlah individu warga ketika suatu kategori hanya berisi sedikit jiwa (misalnya pekerjaan langka atau RT berpenduduk sangat kecil), `PublicStatisticsDisclosureService::disclose()` memproses seluruh koleksi baris rincian pada tiap dimensi sebelum dikirim ke halaman publik `/statistik`:

- Ambang batas sel kecil diatur lewat `STATISTICS_SMALL_CELL_THRESHOLD` (minimum terkunci `2`, bawaan `5`).
- Seluruh baris dengan `population_count < threshold` dipisahkan ke himpunan `$small`:
  - **Skenario A (2 baris kecil atau lebih & jumlah total gabungan >= ambang batas):** Seluruh baris kecil digabung menjadi satu baris anonim `"Lainnya"` dengan nilai `population_count = $smallTotal`.
  - **Skenario B (hanya 1 baris kecil, atau gabungan tetap < ambang batas):** Baris kecil disembunyikan **dan** 1 kategori aman dengan nilai terbesar turut disembunyikan (*complementary suppression*) agar angka sel kecil tidak dapat dihitung mundur melalui pengurangan total penduduk.
- Pada sisi admin (`StatisticsController::edit` & `SaveDemographicSnapshotRequest`), apabila suatu snapshot memiliki baris di bawah ambang batas (`small_cell_breakdowns_count > 0`), admin wajib mencentang konfirmasi `privacy_review_confirmed` sebelum menekan *Publish*.

### 8.4 Manajemen Media & Penyimpanan Privat (`MediaStorageService`)

Seluruh berkas yang diunggah admin dikelola dalam dua disk terpisah di [config/filesystems.php](../config/filesystems.php):

| Metode Unggah | Disk & Direktori | MIME Diizinkan (Dicek `finfo`) | Aturan Tambahan |
|---|---|---|---|
| `uploadPublicImage()` | Disk `public` (`uploads/YYYY/MM/{uuid}.{ext}`) | `image/jpeg`, `image/png`, `image/webp` | Jika JPEG/PNG >= 80 KiB (`81920` byte), otomatis dikompresi ke WebP (`maxWidth = 1600px`, `quality = 82`) apabila hasil lebih kecil. |
| `uploadPublicAttachment()` | Disk `public` (`uploads/YYYY/MM/{uuid}.{ext}`) | `application/pdf`, `image/jpeg`, `image/png`, `image/webp` | Dipakai untuk lampiran pengumuman publik (maks 5 MB). |
| `uploadPrivateDocument()` | Disk `private` (`documents/YYYY/MM/{uuid}.{ext}`) | `application/pdf`, `.docx`, `.xlsx` | Tersimpan di `storage/app/private`, **tidak** terhubung symlink ke `public/`. |

Mekanisme integritas media pada `MediaStorageService`:

- Ekstensi berkas hasil simpan diturunkan dari hasil inspeksi byte MIME `finfo(FILEINFO_MIME_TYPE)`, bukan dari ekstensi nama file klien, dan nama file diganti UUID acak (`Str::uuid()`).
- Fungsi `isReferenced(MediaAsset $asset)` memeriksa 17 model relasional (termasuk yang berstatus `withTrashed()` pada model ber-`SoftDeletes`) sebelum fungsi `deleteIfUnreferenced()` mengizinkan penghapusan fisik berkas dan baris `media_assets`.

### 8.5 Rate Limiting, Anti-Bot Turnstile, & Audit Trail

1. **Empat Rate Limiter (`AppServiceProvider`):**
   - `admin-login`: `5` permintaan/menit per pasangan `strtolower(username)|ip`.
   - `public-contact`: `3` permintaan per `10 menit` per IP.
   - `public-download`: `30` permintaan/menit per IP.
   - `public-search`: `20` permintaan/menit per IP.
2. **Verifikasi Formulir Kontak (`ContactController` + `TurnstileVerifier`):**
   - Pengiriman pesan kontak membutuhkan persetujuan privasi (`privacy_consent: accepted`), verifikasi token server-to-server ke `https://challenges.cloudflare.com/turnstile/v0/siteverify` (timeout 5 detik), penghapusan tag HTML dengan `strip_tags()`, dan penyimpanan hash IP menggunakan `hash('sha256', $ip . config('app.key'))`.
3. **Audit Log & Sensor Otomatis (`AuditLogService`):**
   - Mencatat `admin_user_id`, `action`, `entity_type`, `entity_id`, `summary` (maks 255 char), `old_values_json`, `new_values_json`, `ip_address`, `user_agent` (maks 500 char), dan `created_at`.
   - Secara rekursif mengganti nilai seluruh key sensitif (`password`, `password_hash`, `password_confirmation`, `current_password`, `remember_token`, `token`, `secret`, `_token`) menjadi `'[REDACTED]'`.
4. **Hardening Router Lokal (`server.php`):**
   - Saat dijalankan via `php artisan serve`, [server.php](../server.php) memblokir traversal `..`, null byte (`\0`), seluruh URI berawalan titik / dotfile (`preg_match('#(?:^|/)\.[^/]*#', $uri)` misalnya `.env`, `.git`, `.htaccess`), menolak penyajian file `.php` langsung dari aset statis, dan hanya melayani ekstensi dalam allowlist `$mimeMap` (`css`, `js`, `mjs`, `json`, `geojson`, `woff2`, `woff`, `webp`, `png`, `jpg`, `jpeg`, `svg`, `ico`, `pdf`) dengan header `X-Content-Type-Options: nosniff`, `Cache-Control`, serta kompresi gzip otomatis.

---

## 9. Sistem Desain UI/UX, Peta GIS Interaktif, & Kinerja Frontend

### 9.1 Token Desain Tailwind CSS v4 ([resources/css/app.css](../resources/css/app.css))

Antarmuka publik maupun dashboard admin memakai sistem desain terpadu berbasis palet biru-navy pemerintahan desa dan tipografi lokal yang terintegrasi ke `@theme` Tailwind v4:

| Kategori Token | Variabel CSS | Nilai Hex / Spesifikasi | Fungsi Visual |
|---|---|---|---|
| **Brand Utama** | `--color-brand-green` / `--color-brand-green-hover` | `#185480` / `#1B4B75` | Warna aksi primer, tombol utama, ikon penekanan, indikator aktif. |
| **Navy Pemerintahan** | `--color-brand-forest` / `--color-brand-forest-deep` | `#0F2F48` / `#081D2E` | Top bar, footer resmi, teks judul gelap, tombol pil mobile. |
| **Aksen & Latar Lembut** | `--color-brand-paddy` / `--color-brand-mist` / `--color-brand-paddy-soft` | `#4699CB` / `#EAF3F9` / `#EBF4FA` | Garis pemisah atas footer 3px, badge kategori, highlight blok RPJMDes. |
| **Campuran / Mix** | `--color-brand-mix-dark` / `--color-brand-mix-bright` | `#102F4B` / `#1D74B7` | Tautan redaksional, ring fokus aksesibilitas `:focus-visible`. |
| **Permukaan & Teks** | `--color-surface` / `--color-surface-alt` / `--color-ink` / `--color-ink-muted` | `#FDFDFD` / `#F4F7FA` / `#081D2E` / `#4A6073` | Ritme blok berselang-seling bersih dan kontras tinggi WCAG AA. |
| **Garis Pemisah** | `--color-line` / `--color-line-strong` | `#DCE6EE` / `#80B5D6` | Border kartu 1px dan border input form. |
| **Warna Semantik** | Success, Warning, Danger, Info (`*-text`, `*-bg`, `*-border`) | Hijau `#1F5E34`, Kuning `#7A5600`, Merah `#9B2226`, Biru `#0F2F48` | Alert validasi, badge status konten (`ContentStatus`), status jam buka. |
| **Font & Layout** | `--font-heading` / `--font-sans` / `--container-container` / `--container-editorial` | `Plus Jakarta Sans` & `Inter` lokal (`public/fonts/*.woff2`) / `1240px` / `720px` | Zero external font request; konsisten antar desktop & seluler. |

Kelas utilitas khusus pada `app.css`:
- `.editorial-prose`: styling otomatis elemen hasil HTMLPurifier (`h2`, `h3`, `h4`, `ul`, `ol`, `blockquote`, `a`, `table`, `th`, `td`) dengan `line-height: 1.75` dan ukuran responsif.
- `.tabular-nums`: menerapkan `font-variant-numeric: tabular-nums` agar seluruh angka statistik, anggaran rupiah, tanggal, dan jam buka sejajar rapi secara vertikal.

### 9.2 Arsitektur Layout Publik, Navigasi Responsif, & Jam Pelayanan Langsung

Struktur [layouts/public.blade.php](../resources/views/layouts/public.blade.php) dirancang responsif lintas ukuran layar tanpa duplikasi kontrol navigasi:

1. **Skip Link WCAG 2.1 AA:** Tautan *Langsung ke Konten Utama* (`#main-content`) muncul saat fokus keyboard.
2. **Government Top Bar & Status Jam Pelayanan Live ([office-hours-status.blade.php](../resources/views/components/ui/office-hours-status.blade.php)):**
   - Memparsing string jadwal operasional desa (dari `village_profile.operational_hours_json`) dengan fallback default Senin–Kamis `08.00–15.00 WIB` (istirahat `12.00–13.00 WIB`) dan Jumat `08.00–11.30 WIB`.
   - Status awal dirender server-side oleh PHP (`Asia/Jakarta`), lalu diperbarui otomatis setiap 20 detik di browser menggunakan `Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta' })` dan `id-ID` agar selalu akurat terhadap WIB terlepas dari zona waktu perangkat pengunjung.
   - Mendukung 3 mode tampilan: `topbar` (desktop), `mobile-bar` (< 768px), dan `card` (Beranda & Kontak).
3. **Header & Navigasi Desktop (`>= 1024px`):**
   - Baris identitas memuat logo desa, nama resmi pemerintah desa, kecamatan/kabupaten, input pencarian `#desktop-search` (bila `module_search_enabled` aktif), dan CTA `Kontak Resmi`.
   - Bar navigasi sticky (`h-[52px]`) memuat 8 menu utama: *Beranda*, dropdown *Profil Desa* (6 subhalaman), dropdown *Informasi Desa* (Berita, Pengumuman, Agenda, serta opsional Pembangunan, Realisasi, APBDes, Layanan Surat, PPID), *Statistik*, dropdown *Potensi Desa* (Ringkasan & UMKM), dropdown *Galeri* (Foto & Video), *Dokumen Publik*, dan *Kontak*.
4. **Header Mobile & Tablet (`< 1024px`), Drawer Kanan, & Floating Pill (`< 768px`):**
   - Header mobile hanya menampilkan logo/identitas ringkas, 1 tombol pembuka bar pencarian `#mobile-search-input`, dan tombol menu hamburger di tablet (`md:flex lg:hidden`).
   - Pada viewport ponsel (`< 768px`), satu-satunya tombol pemicu menu adalah **floating pill kanan bawah** (`Menu` / `Tutup`) agar mudah dijangkau ibu jari.
   - Menekan tombol tersebut membuka **drawer geser dari kanan** (`w-[86vw] max-w-[360px]`) berlatar putih solid (`bg-white`) tanpa efek blur atau grid ikon duplikat.
5. **Footer Resmi:** 4 kolom responsif berisi identitas alamat/kode pos, daftar tautan Profil & Informasi, tautan Potensi & Publikasi, kontak kantor desa, tahun hak cipta dinamis (`footer_copyright_year`), tautan Kebijakan Privasi & Peta Situs HTML, serta siluet botani `<x-botanical.footer-silhouette />`.

### 9.3 Layout Admin & Katalog Komponen UI Blade (`resources/views/components/`)

Area internal menggunakan dua layout:
- [layouts/guest-admin.blade.php](../resources/views/layouts/guest-admin.blade.php): layout terpusat (`max-w-[420px]`) ber-tag `noindex, nofollow` dengan preload font lokal untuk halaman Login, Lupa Password, dan Reset Password.
- [layouts/admin.blade.php](../resources/views/layouts/admin.blade.php): sidebar tetap selebar `256px` di desktop (slide-over di mobile) yang mengelompokkan menu secara kondisional sesuai `@if($adminUser?->can(...))` menjadi 6 kelompok (*Ringkasan*, *Profil & Kelembagaan*, *Informasi Desa*, *Statistik, Potensi, & Data*, *Galeri & Dokumen*, *Administrasi Sistem*, & *Komunikasi*), ditambah top utility bar dengan profil peran aktif, tautan *Lihat Website*, dan tombol POST *Keluar*.

Komponen Blade terpakai ulang di `resources/views/components/`:
- `ui/`: `button` (5 varian: `primary`, `secondary`, `ghost`, `danger`, `neutral`; 3 ukuran), `badge` (7 tone semantik), `alert` (4 tone ARIA `role="alert"`), `breadcrumb`, `empty-state`, `icon` (37 ikon SVG inline Lucide tanpa dependensi eksternal), `office-hours-status`, `pagination`.
- `cards/`: `news-card`, `official-card`, `stat-card`, `umkm-card`.
- `forms/`: `input`, `select`, `textarea`.
- `botanical/`: `footer-silhouette`, `paddy-corner`, `section-divider`.
- `map/`: `village-map`.

### 9.4 Sistem Peta GIS Interaktif (`village-map.blade.php`)

Komponen `<x-map.village-map>` mengintegrasikan pustaka Leaflet `1.9.4` (dimuat dinamis dengan singleton promise `window.__loadLeafletAssets`) dengan data geospasial lokal:

1. **Batas Wilayah Administratif GeoJSON:** Memprioritaskan nilai kustom `site_settings['village_boundary_geojson']` jika diisi oleh `Super Admin` di `/admin/pengaturan`, dan melakukan fallback otomatis ke [satriamekar-boundary.geojson](../public/geojson/satriamekar-boundary.geojson) (kode wilayah Kemendagri `32.16.05.2003`, luas referensi `4.5 km²`). Pengunjung dapat menyalakan/mematikan garis batas lewat checkbox dan mengklik tombol *Fokus Wilayah* (`fitBounds`).
2. **Switcher Basemap Ganda:** Memungkinkan pergantian instan antara **Peta Jalan** (`OpenStreetMap`) dan **Citra Satelit** (`Esri World Imagery`) dengan penyesuaian kontras otomatis warna poligon batas wilayah (`#185480` pada peta jalan, `#FFFFFF` pada citra satelit).
3. **10 Titik Lokasi Penting (*Interest Points*) dari [satriamekar-pois.json](../public/geojson/satriamekar-pois.json):**
   - Marker utama `kantor-desa-satriamekar` otomatis disinkronkan dengan koordinat `latitude`/`longitude` dan judul `official_name` dari `village_profile`.
   - Kategori terklasifikasi 6 warna & ikon SVG internal: *Pemerintahan* (Kantor Pemerintah Desa Satriamekar), *Pendidikan* (SDN Satria Mekar 01 & 02), *Kesehatan* (Klinik Dokter Wanti), *Tempat Ibadah* (Masjid Nurul Muhajirin, Masjid Nurul Ihsan, Masjid Jamie Nurul Muslim), *Ekonomi / UMKM* (Sentra Niaga & Ritel Warga Prambanan), serta *Kawasan & Ruang Publik* (Kawasan Griya Kota Bekasi 2 & Kawasan Taman Komunitas Darmawangsa).
   - Dilengkapi toolbar pencarian teks real-time (`[data-poi-search]`), filter dropdown kategori, reset filter, daftar kartu POI interaktif (`showPoiList`), dan tautan arah Google Maps per titik maupun kantor desa.
4. **Mode Pemuatan Hemat Bandwidth:** Halaman `/profil/peta` memuat otomatis saat kontainer memasuki viewport via `IntersectionObserver` (`rootMargin: '450px 0px'`), sedangkan halaman Beranda memakai `:defer-until-click="true"` (tombol *Muat Peta Interaktif*) agar request eksternal OpenStreetMap/Leaflet tidak membebani Initial Page Load beranda.

### 9.5 Strategi Caching, Chart.js Lazy Loading, & Optimasi Aset

- **Versioned Public Cache (`PublicPageCache`):**
  - Daripada mengandalkan cache tag atau menyimpan objek Eloquent PHP mentah (yang berisiko terhadap `serializable_classes => false`), `PublicPageCache` menyimpan versi integer (`portal.cache_ver.home` dan `portal.cache_ver.budget`) dan array atribut mentah, lalu merekonstruksi model melalui `hydrateModel()` dan `hydrateCollection()`.
  - `AppServiceProvider::registerPublicCacheInvalidation()` mendaftarkan listener `saved`, `deleted`, dan `restored` pada **20 model publikasi beranda** (otomatis memanggil `PublicPageCache::bumpHome()`) serta `BudgetReport` & `BudgetEntry` (otomatis memanggil `PublicPageCache::bumpBudget()`).
- **Dynamic Import Grafik ([statistik-charts.js](../resources/js/statistik-charts.js)):**
  - Bundel `Chart.js` hanya diunduh oleh browser saat elemen `canvas[data-stat-chart]` masuk ke viewport (`IntersectionObserver`, `rootMargin: '120px 0px'`) melalui dynamic `import('chart.js')` dan hanya mendaftarkan controller/element yang terpakai (`BarController`, `DoughnutController`, `BarElement`, `ArcElement`, `CategoryScale`, `LinearScale`, `Tooltip`, `Legend`).
- **Preloading & Optimalisasi Gambar:**
  - Font WOFF2 lokal di-preload pada `<head>`; di Beranda, gambar Hero mendapat `fetchpriority="high"` sedangkan gambar lain memakai `loading="lazy"` + `decoding="async"`. Gambar JPEG/PNG berukuran >= 80 KiB otomatis dikonversi ke WebP saat unggah maupun melalui perintah batch `portal:optimize-images`.

---

## 10. Operasional Produksi, Validasi Input, Backup/Restore, Pengujian, & CI/CD

### 10.1 Katalog Lengkap Aturan Validasi Input (34 `FormRequest`)

Seluruh endpoint mutasi internal dan formulir kontak publik memisahkan logika validasi serta pemeriksaan izin ke kelas `FormRequest` di `app/Http/Requests/Admin/`.

#### A. Profil Desa, Kelembagaan, & Pengaturan Sistem

| Kelas FormRequest | Otorisasi (`authorize`) | Aturan Validasi Kunci & Batas Ukuran |
|---|---|---|
| `LoginRequest` | `true` (publik menuju `/admin/login`) | `username` wajib `max:60`; `password` wajib `min:8`. |
| `SaveAdminUserRequest` | `users.manage` | `name` `max:150`, `username` `alpha_dash max:80` unik, `email` `email:rfc max:190` unik, `password` wajib saat buat (`Password::min(10)->mixedCase()->numbers()->symbols()`, `confirmed`), `roles` min 1 guard `admin`, `withValidator` melarang non-`Super Admin` menetapkan role `Super Admin`. |
| `UpdateVillageProfileRequest` | `village_profile.manage` | `village_name` (`max:120`), `official_name` (`max:180`), kecamatan/kabupaten/provinsi (`max:120`), `postal_code` (`max:10`), `latitude` (`-90..90`), `longitude` (`-180..180`), `area_km2` (`0..10000`), `social_{instagram,facebook,youtube}` wajib `url:http,https`, `logo` (`jpg,jpeg,png,webp`, maks `2048 KB`), `hero_image` (maks `4096 KB`), `withValidator` memblokir `module_contact_form_enabled` jika Turnstile belum terkonfigurasi. |
| `SaveVillageGreetingRequest` | `greetings.manage` | `village_official_id` opsional, `speaker_name` & `speaker_title` (`max:150`), `term_label` (`max:80`), `headline` (`max:200`), `excerpt` (`max:500`), `body` wajib, `photo` (`jpg,jpeg,png,webp`, maks `2048 KB`), `workflow_action` (`draft,pending_review,publish,archived`). |
| `UpdateVillageHistoryRequest` | `village_profile.manage` | `title` (`max:200`), `content` wajib, `source_note` (`max:255`), `status` (`draft,published`), `cover_image` (maks `4096 KB`). |
| `SaveHistoryMilestoneRequest` | `village_profile.manage` | `year_label` (`max:30`), `event_title` (`max:200`), `description` (`max:1000`), `sort_order` (`0..999`), `status` (`draft,published`). |
| `SaveVillageVisionRequest` | `village_profile.manage` | `vision_text` (`max:2000`), `period_start` (`1990..2100`), `period_end` (`gte:period_start`, `max:2100`), `missions.*` (`max:1000`), `status` (`draft,published,archived`). |
| `SaveOrganizationalPositionRequest` | `officials.manage` | `parent_position_id` opsional, `position_code` (`max:40`, unik), `position_name` (`max:150`), `unit_name` (`max:120`), `sort_order` (`0..999`). |
| `SaveVillageOfficialRequest` | `officials.manage` | `position_id` wajib, `name` (`max:150`), `bio` (`max:2000`), `term_start`/`term_end` (`after_or_equal:term_start`), `display_order` (`0..999`), `status` (`draft,published,archived`), `photo` (maks `2048 KB`). |
| `SaveAdministrativeUnitRequest` | `regions.manage` | `unit_type` (`Rule::enum(AdministrativeUnitType)`), `unit_code` (`max:30`, unik), `unit_name` (`max:120`), `head_name` (`max:150`), `head_name_public` boolean, `sort_order` (`0..999`). |
| `UpdateVillageBoundariesRequest` | `regions.manage` | `boundaries` array (`neighbor_name max:150`, `neighbor_subdistrict max:150`, `source_note max:255`). |
| `UpdateSiteSettingsRequest` | `settings.manage` | 6 toggle `module_*` boolean, `footer_copyright_year` (`2020..2100`), `village_boundary_geojson` (`max:200000`), `withValidator` memvalidasi JSON GeoJSON (`FeatureCollection`, `Feature`, `Polygon`, `MultiPolygon`) & mewajibkan Turnstile untuk form kontak. |

#### B. Informasi Publik, Statistik, Potensi, UMKM, Galeri, & Dokumen

| Kelas FormRequest | Otorisasi (`authorize`) | Aturan Validasi Kunci & Batas Ukuran |
|---|---|---|
| `SaveNewsCategoryRequest` | `news.{create,update,publish}` | `name` (`max:100`), `slug` (`alpha_dash max:120`, unik), `description` (`max:255`). |
| `SaveNewsPostRequest` | `news.create` / `news.{update,publish}` | `category_id`, `title` (`max:200`), `slug` (`alpha_dash max:220`, unik), `excerpt` (`max:500`), `body` wajib, `thumbnail` (maks `4096 KB`), `meta_title` (`max:160`), `meta_description` (`max:300`), `workflow_action`. |
| `SaveAnnouncementRequest` | `announcements.{manage,publish}` | `title` (`max:200`), `content` wajib, `priority` (`AnnouncementPriority`), `starts_at`/`ends_at` (`after_or_equal:starts_at`), `attachment` (`pdf,jpg,jpeg,png,webp`, maks `5120 KB`). |
| `SaveEventRequest` | `events.manage` | `title` (`max:200`), `description` wajib, `starts_at` wajib, `ends_at` (`after_or_equal:starts_at`), `location` (`max:200`), `organizer_name` (`max:150`), `event_status` (`EventStatus`), `cover` (maks `4096 KB`). |
| `SaveDemographicSnapshotRequest` | `statistics.{create,update,publish}` | `period_year` (`1990..2100`), `period_key` (`max:30`, unik komposit per tahun), `period_date` wajib, `source_note` (`max:255`), `indicator_notes` (`max:2000`), `withValidator` cek `male + female <= total` & wajib `privacy_review_confirmed` saat `publish` jika ada rincian `< threshold`. |
| `SaveDemographicBreakdownRequest` | `statistics.{create,update,publish}` | `dimension` (`DemographicDimension`), `category_name` (`max:120`), `administrative_unit_id` opsional, `population_count` integer `>= 0`, `sort_order` (`0..999`). |
| `SaveVillagePotentialRequest` | `potential.manage` | `category_id`, `title` (`max:200`), `description` wajib, `location` (`max:200`), `source_note` (`max:255`), `cover` (maks `4096 KB`), `workflow_action`. |
| `SaveBusinessProfileRequest` | `umkm.{manage,publish}` | `category_id`, `business_code` (`max:50`, unik), `business_name` (`max:180`), `owner_display_name` (`max:120`), `administrative_unit_id` wajib, `public_phone` (`max:40`), `consent_note` (`required_if:public_contact_consent,1`, `max:255`), `cover` (maks `4096 KB`). |
| `SaveBusinessProductRequest` | `umkm.{manage,publish}` | `business_id`, `product_name` (`max:180`), `description` (`max:2000`), `packaging_info` (`max:150`), `certification_note` (`max:150`), `price_label` (`max:80`), `status` (`draft,pending_review,published,archived`), `image` (maks `4096 KB`). |
| `SaveGalleryAlbumRequest` | `gallery.manage` | `title` (`max:200`), `description` (`max:2000`), `category` (`max:80`), `event_date`, `location` (`max:200`), `cover` (maks `4096 KB`), `workflow_action` (`draft,publish,archived`). |
| `SaveGalleryItemRequest` | `gallery.manage` | `photo` wajib (maks `4096 KB`), `alt_text` wajib (`max:255`), `caption` (`max:255`), `photographer_credit` (`max:120`), `sort_order` (`0..999`). |
| `SaveVillageVideoRequest` | `videos.manage` | `title` (`max:200`), `description` (`max:2000`), `external_url` (`url max:500`), `duration_seconds` (`1..86400`), `thumbnail` (maks `2048 KB`), `withValidator` wajib lolos `VillageVideo::extractYoutubeId()`. |
| `SavePublicDocumentRequest` | `documents.{upload,publish}` | `category_id`, `title` (`max:200`), `document_number` (`max:100`), `description` (`max:2000`), `document_year` (`1990..2100`), `visibility` (`private,public`), `document_file` (wajib saat buat, `pdf,docx,xlsx`, maks `10240 KB`). |
| `ReviewContentRequest` | `true` *(dibatasi middleware rute)* | `decision` (`approve,reject,archive`), `rejection_note` (`required_if:decision,reject`, `max:1000`). |
| `UploadImportFileRequest` | `imports.create` | `dataset_key` (`ImportDatasetKey`), `duplicate_policy` (`skip,update`), `file` wajib (`max:{desa.import.max_file_kb}`). |
| `ContactMessageRequest` | `true` *(abort `404` bila nonaktif)* | `sender_name` (`max:100`), `sender_contact` (`max:150`), `subject` (`max:150`), `message` (`max:1000`), `privacy_consent` (`accepted`), `cf-turnstile-response` (`max:2048`). |

#### C. Modul Lanjutan Opsional (Anggaran, Pembangunan, Layanan, PPID)

| Kelas FormRequest | Otorisasi (`authorize`) | Aturan Validasi Kunci & Batas Ukuran |
|---|---|---|
| `SaveBudgetReportRequest` | `budgets.{create,update,publish}` | `fiscal_year` (`2000..2100`, unik di `budget_reports`), `title` (`max:180`), `source_note` (`max:255`), `realization_cutoff_date`, `notes` (`max:2000`). |
| `SaveBudgetEntryRequest` | `budgets.{create,update,publish}` | `section` (`BudgetSection`), `category_name` (`max:150`), `budget_amount` (`integer >= 0`), `realized_amount` (`integer >= 0`), `sort_order` (`0..999`). |
| `SaveVillageWorkRequest` | `works.{create,update,publish}` | `fiscal_year` (`2000..2100`), `title` (`max:180`), `sector` (`max:100`), `location_note` (`max:200`), `executor_name` (`max:120`), `funding_source` (`max:120`), `budget_amount`/`realized_amount` (`>= 0`), `physical_progress_pct` (`0..100`), `work_status` (`VillageWorkStatus`), `target_end_date` (`after_or_equal:start_date`), `before_media` & `after_media` (image maks `3072 KB`). |
| `SaveVillageWorkUpdateRequest` | `works.{create,update,publish}` | `report_date`, `progress_pct` (`0..100`), `spent_amount` (`integer >= 0`), `summary` (`max:255`), `photo_media` (image maks `3072 KB`). |
| `SaveServiceGuideRequest` | `services.{manage,publish}` | `title` (`max:180`), `category` (`ServiceGuideCategory`), `summary` (`max:500`), `requirements_text` (`max:4000`), `steps_text` (`max:4000`), `estimated_duration` (`max:100`), `fee_note` (`max:120`), `service_hours` (`max:150`), `form_document_id`, `sort_order` (`0..999`). |
| `SavePpidItemRequest` | `services.{manage,publish}` | `title` (`max:180`), `classification` (`PpidClassification`), `responsible_unit` (`max:120`), `summary` (`max:2000`), `document_id`, `external_url` (`max:500`, validasi custom anti `//` dan hanya `http`/`https` atau path `/`), `published_year` (`2000..2100`). |

---

### 10.2 Katalog Lengkap 15 Database Seeders (`database/seeders/`)

Seeder dibagi menjadi dua kelompok tegas: **Seeder Inti Produksi** (otomatis dijalankan oleh `DatabaseSeeder`) dan **Seeder Referensi/Demo Opsional** (untuk simulasi, portofolio, dan pengujian).

#### A. Seeder Inti (`DatabaseSeeder::run()`)

| Urutan | Kelas Seeder | Fungsi & Perilaku Idempoten |
|---|---|---|
| 1 | `RoleAndPermissionSeeder` | Meregistrasikan 58 permission pada guard `admin` dan 4 role bawaan (`Super Admin`, `Admin Desa`, `Editor`, `Operator Data`) dengan `updateOrCreate` & `syncPermissions`. |
| 2 | `SiteSettingSeeder` | Mengisi 7 pengaturan default (`module_map_enabled=1`, `module_search_enabled=1`, `module_contact_form_enabled=0`, `module_development_enabled=0`, `module_apbdes_enabled=0`, `module_service_guide_enabled=0`, `footer_copyright_year=2026`) dengan `firstOrCreate`. |
| 3 | `VillageProfileSeeder` | Mengisi baris awal `village_profile` jika belum ada (`Desa Satria Mekar`, `Tambun Utara`, `Kabupaten Bekasi`, `Jawa Barat`). |
| 4 | `NewsCategorySeeder` | Mengisi 6 kategori berita (`Pemerintahan Desa`, `Pembangunan Desa`, `Kemasyarakatan`, `Kesehatan & Posyandu`, `Ekonomi & UMKM`, `Pendidikan & Budaya`). |
| 5 | `PotentialAndBusinessCategorySeeder` | Mengisi 4 kategori potensi desa (`Wisata & Kebudayaan`, `Pertanian & Perkebunan`, `Peternakan & Perikanan`, `Kerajinan & Industri Lokal`) dan 5 kategori UMKM (`Kuliner & Makanan Olahan`, `Kerajinan & Konveksi`, `Pertanian & Pangan`, `Jasa & Perdagangan`, `Peternakan & Perikanan`). |
| 6 | `DocumentCategorySeeder` | Mengisi 5 kategori dokumen publik (`Peraturan Desa`, `Perencanaan Desa`, `Laporan & Rekapitulasi Publik`, `Surat Edaran & Pengumuman Resmi`, `Peta & Profil Resmi Desa`). |
| 7 | `ImportTemplateSeeder` | Menyimpan skema kolom (`schema_json`), baris contoh (`sample_row`), dan preset mapping versi `1.0` untuk seluruh 7 `ImportDatasetKey`. |
| 8 | `AdminUserSeeder` | Membuat akun `Super Admin` awal dari `.env` (`INITIAL_SUPERADMIN_USERNAME`, `INITIAL_SUPERADMIN_EMAIL`, `INITIAL_SUPERADMIN_PASSWORD`). Di luar environment `testing`, melempar `RuntimeException` bila `INITIAL_SUPERADMIN_PASSWORD` kosong agar tidak ada password hard-coded di repositori. |
| 9 | `DemoRoleAccountsSeeder` | **Hanya aktif saat `APP_ENV=local`**. Membuat akun demo lokal (`admin_desa_demo`, `editor_demo`, `operator_data_demo`) jika `DEMO_ADMIN_DESA_PASSWORD`, `DEMO_EDITOR_PASSWORD`, dan `DEMO_OPERATOR_DATA_PASSWORD` terisi di `.env`. |

#### B. Seeder Referensi & Demo Opsional

| Kelas Seeder | Isi Data & Peringatan Penggunaan |
|---|---|
| `SatriaMekarReferenceSeeder` | Mengisi profil administratif referensi Desa Satriamekar (`32.16.05.2003`, luas `4.50 km²`, koordinat `-6.197538, 107.043422`), 4 batas wilayah Kemendagri, 8 jabatan organisasi sesuai Permendagri No. 84 Tahun 2015 (`KADES`, `SEKDES`, `KAUR_TU`, `KAUR_KEU`, `KAUR_PER`, `KASI_PEM`, `KASI_KESRA`, `KASI_PEL`), placeholder `Kepala Desa Contoh`, sejarah wilayah, visi-misi simulasi, snapshot demografi publikasi BPS 2024 (`68.561` jiwa), dan 1 berita sambutan simulasi. |
| `SatriaMekarFullDemoSeeder` | Memanggil `SatriaMekarReferenceSeeder`, `BudgetTransparencySeeder`, `DevelopmentMonitoringSeeder`, dan `ServiceGuideAndPpidSeeder`, lalu melengkapi seluruh data demo fiktif: telepon placeholder `(021) 555-0100`, email `kontak@example.test`, jam layanan, perangkat desa, Dusun/RW/RT, rincian demografi multi-periode, berita, pengumuman, agenda, UMKM & produk lokal, potensi desa, album galeri, video YouTube, dokumen PDF privat, dan aset gambar. **Dilarang dipakai sebagai konten resmi produksi tanpa verifikasi Pemdes.** |
| `BudgetTransparencySeeder` | Data ilustrasi APBDes Tahun Anggaran `2026` dan `2025` lengkap dengan pos `revenue`, `expenditure` (5 bidang Permendagri 20/2018), dan `financing` (`SiLPA Tahun Sebelumnya`). |
| `DevelopmentMonitoringSeeder` | Data ilustrasi kegiatan `village_works` (mis. normalisasi drainase Kampung Pisangan TA 2026) terhubung ke `BudgetReport` & `AdministrativeUnit` beserta log progres. |
| `ServiceGuideAndPpidSeeder` | Contoh panduan layanan loket (`KTP/KK`, `Domisili`, dll.) tanpa NIK dan item klasifikasi PPID Desa untuk demonstrasi modul opsional. |

---

### 10.3 Perintah Artisan Operasional, Backup/Restore, & Cron Scheduler

Aplikasi menyertakan 4 Artisan command kustom di `app/Console/Commands/` serta skrip pendamping Linux di [docs/scripts/](scripts/).

#### A. `portal:backup` (`PortalBackupCommand`)

Signature:
```bash
php artisan portal:backup [--output=] [--retention=14]
```

Mekanisme kerja:
1. Membentuk folder sementara di `storage/app/backups/tmp-{timestamp}-{rand}` dan mengekspor database sesuai driver aktif:
   - **SQLite:** Menggunakan `VACUUM INTO '{target}'` untuk membuat snapshot atomik yang konsisten (tanpa lock parsial), dengan fallback `File::copy`.
   - **MySQL / MariaDB:** Menjalankan proses `mysqldump --single-transaction --routines --triggers` dengan credential dari konfigurasi `database.connections` menggunakan variabel env `MYSQL_PWD` (tidak menaruh password pada argumen CLI).
2. Menghitung hash **SHA-256** berkas database hasil ekspor.
3. Mengemas berkas database (`database/database.sql` atau `database/database.sqlite`), seluruh isi `storage/app/public` (mengabaikan `.gitignore`), dan seluruh isi `storage/app/private` ke arsip ZIP tunggal (`storage/app/backups/webdesa-backup-YYYYMMDD-HHMMSS.zip`).
4. Menulis `manifest.json` di root ZIP berisi `app_name`, `app_env`, `created_at` (WIB), `db_connection`, `db_driver`, `database_file`, `database_sha256`, `public_files_count`, dan `private_files_count`.
5. Bila `--output` tidak dikustomisasi, otomatis membersihkan arsip lama melebihi jumlah `--retention` (bawaan 14 arsip terbaru).

#### B. `portal:restore` (`PortalRestoreCommand`)

Signature:
```bash
php artisan portal:restore {archive} [--verify-only] [--force]
```

Mekanisme validasi keamanan & pemulihan:
1. Mewajibkan salah satu dari flag `--verify-only` (*Restore Drill* non-destruktif) atau `--force` (pemulihan sistem live).
2. **Mitigasi Zip Slip & Symlink (`assert` pre-extraction):**
   - Memvalidasi keberadaan dan struktur JSON `manifest.json`, serta memastikan `manifest['database_file']` tidak mengandung null byte, leading `/`, drive letter Windows (`C:`), ataupun segmen traversal `..`.
   - Memindai setiap entry di dalam `ZipArchive` **sebelum** memanggil `extractTo()`: menolak path absolut, `..`, null byte, maupun entri UNIX symlink (`(($stat['external_attributes'] >> 16) & 0xF000) === 0xA000`).
   - Memverifikasi `realpath($dbExtractedPath)` berada di dalam `realpath($tempDir)`.
3. **Verifikasi Integritas:**
   - Membandingkan checksum SHA-256 berkas database dengan `manifest['database_sha256']` memakai `hash_equals()` (*timing-safe comparison*).
   - Untuk driver SQLite, menjalankan `PRAGMA integrity_check` via PDO dan mewajibkan hasil `'ok'`.
4. **Mode `--verify-only` vs `--force`:**
   - `--verify-only` berhenti dengan kode `0` (`RESTORE DRILL LULUS`) setelah menampilkan ringkasan dan menghapus direktori temporer.
   - `--force` membuat cadangan cepat `.pre-restore.bak` (untuk SQLite) atau mengimpor via `mysql` CLI, lalu menyalin kembali folder `storage/public` dan `storage/private`.

#### C. `portal:security-check` (`PortalSecurityCheckCommand`)

Signature:
```bash
php artisan portal:security-check [--strict]
```

Menjalankan **8 pemeriksaan konfigurasi** dan menampilkan tabel `PASS`/`FAIL`:
1. `APP_KEY terkonfigurasi` (`filled(config('app.key'))`).
2. `APP_DEBUG aman untuk environment` (gagal bila `production` dan `APP_DEBUG=true`).
3. `Cookie sesi HTTPS (SESSION_SECURE_COOKIE)` (wajib `true` bila `production` dan `APP_URL` diawali `https://`).
4. `Storage private terisolasi dari public/` (memastikan `public/private` tidak ada maupun bukan symlink).
5. `Direktori storage/app dapat ditulis` (`File::isWritable`).
6. `Koneksi database` aktif (`DB::connection()->getPdo()`).
7. `Minimal 1 Super Admin aktif tersedia` (`AdminUser::where('is_active', true)->role('Super Admin', 'admin')->exists()`).
8. `Jadwal backup otomatis (portal:backup)` terdaftar di Laravel `Schedule`.

Mengembalikan exit code gagal (`1`) apabila terdapat cek yang `FAIL` dan dijalankan dengan `--strict` atau di environment `production`.

#### D. `portal:optimize-images` (`PortalOptimizeImagesCommand`)

Signature:
```bash
php artisan portal:optimize-images [--min-kb=40] [--quality=82]
```

Mengiterasi record `MediaAsset` pada disk `public` bertipe `image/jpeg` atau `image/png` di atas ambang ukuran (`40 KB` default), mengonversi ke WebP (`maxWidth = 1600px`, kualitas `82` terkunci pada rentang `50..95`) lewat GD `imagewebp()`, memperbarui metadata `MediaAsset` bila ukuran berkurang, menghapus file lama, lalu membump cache `VillageProfile::forgetCache()` dan `PublicPageCache::bumpHome()`.

#### E. Jadwal Cron Otomatis ([routes/console.php](../routes/console.php)) & Skrip Shell ([docs/scripts/](scripts/))

| Jadwal (WIB) | Perintah / Skrip | Mekanisme & Tujuan |
|---|---|---|
| `02:30` harian | `portal:backup --retention=14` | Dilindungi `->withoutOverlapping()`, membuat backup harian database + media public/private. |
| `03:00` harian | `auth:clear-resets` | Menghapus token reset password admin yang telah kedaluwarsa. |
| Cron Linux opsional (`02:00`) | [docs/scripts/backup.sh](scripts/backup.sh) | Menjalankan `portal:backup`, memverifikasi arsip terbaru via `portal:restore --verify-only`, dan menyalin arsip ke `$OFFSITE_BACKUP_DIR` jika dikonfigurasi. |
| Uji berkala | [docs/scripts/restore-drill.sh](scripts/restore-drill.sh) | Menjalankan uji pemulihan (`--verify-only`) terhadap arsip terbaru atau path tertentu. |

---

### 10.4 Peta Lengkap 24 Controller Admin, Pencatatan Audit Log, & Inventori View

Setiap aksi mutasi administratif direkam ke tabel `audit_logs` dengan `entity_type` dan `action` terstandar agar seluruh perubahan konten, data, pengguna, peran, dan pengaturan dapat ditelusuri ulang melalui `/admin/audit-log`.

| Controller Admin | View Utama (`resources/views/admin/`) | `entity_type` & `action` Audit Log | Mekanisme & Fitur Khusus |
|---|---|---|---|
| `DashboardController` | `dashboard.blade.php` | *(Read-only)* | Menampilkan 12 metrik ringkasan konten/akun, batch impor terbaru, dan 10 log audit terakhir. |
| `AuthController` | `auth/{login,forgot-password,reset-password}.blade.php` | `admin_users`: `login_success`, `login_failed`, `login_blocked_inactive`, `logout` | Regenerasi sesi saat login, broker reset password `admin_users`, pembersihan sesi DB saat reset password. |
| `ProfileManagementController` | `profil/edit.blade.php`, `sambutan/{index,form}.blade.php`, `sejarah/edit.blade.php`, `visi-misi/index.blade.php` | `village_profile` (`update`), `village_greetings` (`create`/`update`/`review`), `village_history` (`update`), `history_milestones` (`create`/`delete`), `village_visions` (`create`/`update`) | Memparsing jam pelayanan per baris menjadi JSON, mengganti `is_current` visi lama secara atomik, mengunggah logo/hero via `MediaStorageService`, serta mensinkronkan `module_contact_form_enabled`. |
| `OfficialController` | `perangkat/index.blade.php` | `organizational_positions` (`create`), `village_officials` (`create`/`update`) | Manajemen struktur jabatan & profil pejabat (masa jabatan `term_start`/`term_end`, potret, urutan tampil). |
| `RegionController` | `wilayah/index.blade.php` | `administrative_units` (`create`/`update`), `village_boundaries` (`update`) | Paginasi 20 unit wilayah terurut Dusun→RW→RT, normalisasi `unit_code` huruf kapital, dan pengelolaan 4 batas mata angin (`BoundaryDirection`). |
| `ContactMessageController` | `kontak/index.blade.php` | `contact_messages` (`update`) | Filter status (`unread`, `read`, `replied`, `archived`), paginasi 15, dan pencatatan `handled_by`. |
| `NewsController` | `berita/{index,form}.blade.php` | `news_posts` (`create`/`update`/`review`/`delete`) | Filter `status` & pencarian `q`, hitungan per status (`$statusCounts`), slug unik otomatis `generateUniqueSlug`, pratinjau internal (`Public\NewsController@preview`), sanitasi HTML `editorial`, dan `SoftDeletes`. |
| `NewsCategoryController` | `berita/kategori.blade.php` | `news_categories` (`create`/`update`/`delete`) | Mencegah penghapusan kategori jika masih dipakai oleh berita (`$category->posts()->withTrashed()->exists()`). |
| `AnnouncementController` | `pengumuman/{index,form}.blade.php` | `announcements` (`create`/`update`/`review`/`delete`) | Prioritas `penting`/`info`, periode aktif `starts_at`–`ends_at`, unggah lampiran PDF/gambar ke disk publik (`uploadPublicAttachment`), & sanitasi HTML. |
| `EventController` | `agenda/{index,form}.blade.php` | `events` (`create`/`update`/`delete`) | Menghubungkan agenda ke berita terkait (`related_news_id`, maks 30 pilihan terbaru), status acara (`EventStatus`) & status terbit terpisah. |
| `StatisticsController` | `statistik/{index,form}.blade.php` | `demographic_snapshots` (`create`/`update`/`review`), `demographic_breakdowns` (`create`/`update`/`delete`) | Menghitung `small_cell_breakdowns_count`, memblokir mutasi rincian jika induk `Published` tanpa `statistics.publish`. |
| `BudgetController` | `anggaran/{index,form}.blade.php` | `budget_reports` (`create`/`update`/`review`), `budget_entries` (`create`/`update`/`delete`) | Manajemen tahun anggaran unik, rincian per `BudgetSection`, & penguncian mutasi pos saat laporan `Published` bagi non-publisher. |
| `DevelopmentWorkController` | `pembangunan/{index,form}.blade.php` | `village_works` (`create`/`update`/`review`), `village_work_updates` (`create`/`delete`) | Mengunggah foto before/after & foto progres, menautkan ke `BudgetReport` & Dusun, memblokir mutasi progres saat `Published` tanpa `works.publish`. |
| `ServiceGuideController` | `layanan/{index,form}.blade.php` | `public_service_guides` (`create`/`update`/`delete`) | Mengonversi baris teks `requirements_text` & `steps_text` menjadi `requirements_json` & `steps_json`, serta tautan formulir dari `PublicDocument`. |
| `PpidController` | `ppid/{index,form}.blade.php` | `ppid_information_items` (`create`/`update`/`delete`) | Klasifikasi PPID (`periodic`, `immediate`, `everytime`), keterkaitan ke `PublicDocument` privat atau `external_url` tervalidasi. |
| `PotentialController` | `potensi/{index,form}.blade.php` | `village_potentials` (`create`/`update`/`delete`) | Pengelolaan potensi unggulan per kategori & Dusun dengan sanitasi deskripsi HTML. |
| `UmkmController` | `umkm/{index,form}.blade.php` | `business_profiles`, `business_products` | Penegakan flag `public_contact_consent` (kontak dihapus jika consent dimatikan), alur produk `ContentWorkflowService`, & proteksi mutasi produk jika UMKM `Published`. |
| `ImportController` | `impor/{index,mapping,preview}.blade.php` | `import_batches` (`import_upload`, `import_commit`, `import_rollback`) | Wizard 5 tahap lengkap: template `.xlsx`/`.csv`, upload privat, auto-mapping sinonim, validasi staging, galat CSV, commit, & rollback. |
| `GalleryController` | `galeri/{index,form}.blade.php` | `gallery_albums` (`create`/`update`/`delete`), `gallery_items` (`create`/`delete`) | Unggah multi-item foto dengan wajib `alt_text`, hapus foto otomatis membersihkan aset tak terpakai bila user punya `media.delete`. |
| `VideoController` | `video/{index,form}.blade.php` | `village_videos` (`create`/`update`/`delete`) | Ekstraksi & validasi ID video YouTube resmi (`extractYoutubeId`), opsional durasi detik & thumbnail custom. |
| `DocumentController` | `dokumen/{index,form}.blade.php` | `public_documents` (`create`/`update`/`review`) | Menyimpan berkas fisik ke disk `private` (`uploadPrivateDocument`), mengunci `visibility = 'private'` bagi non-publisher, & menyediakan `downloadInternal`. |
| `LetterManagementController` | `surat/{index,show,templates,template-edit}.blade.php` | `letter_application` (`letter_approve`/`letter_reject`), `letter_template` (`update`) | Antrean pengajuan 12 surat warga, unduh berkas privat, keputusan `Approve` (otomatis nomor surat, isi template, WA pickup, cetak A4) atau `Reject` (wajib alasan), serta editor template surat. |
| `ComplaintManagementController` | `pengaduan/{index,show}.blade.php` | `village_complaints` (`update`) | Daftar & filter aduan warga, unduh lampiran & unggah bukti tindak lanjut (`private`), tanggapan resmi + catatan internal, tautan WA, serta saklar ringkasan publik teranonim (`complaints.publish`). |
| `UserManagementController` | `pengguna/{index,edit}.blade.php` | `admin_users` (`create`/`update`) | Manajemen akun, blokir edit akun `Super Admin` oleh non-`Super Admin`, cegah nonaktif diri sendiri, & hapus sesi DB saat nonaktif/ubah password. |
| `RoleManagementController` | `peran/index.blade.php` | `roles` (`create`/`update`/`update_permissions`/`delete`) | Manajemen role kustom & matriks permission per domain; melindungi 4 role bawaan dari ubah nama/hapus. |
| `SettingAndAuditController` | `pengaturan/edit.blade.php`, `audit-log/index.blade.php` | `site_settings` (`update`) | Toggle 6 saklar modul, tahun footer, editor GeoJSON batas wilayah, & filter audit log (per admin, action, entity_type, paginasi 25). |

#### Daftar Lengkap Template Halaman Publik (`resources/views/pages/`)

| Subdirektori | Berkas View Blade | Fungsi Tampilan |
|---|---|---|
| Root `pages/` | `home.blade.php`, `kontak.blade.php`, `kebijakan-privasi.blade.php`, `pencarian.blade.php`, `module-upcoming.blade.php` | Beranda 8 blok, halaman kontak & Turnstile, kebijakan privasi, hasil pencarian terkelompok 9 kategori, dan placeholder modul nonaktif. |
| `pages/profil/` | `layout.blade.php`, `sejarah.blade.php`, `geografis-demografis.blade.php`, `visi-misi.blade.php`, `pemerintahan.blade.php`, `wilayah.blade.php`, `peta.blade.php` | Shell tab profil lokal beserta 6 halaman resmi profil desa. |
| `pages/informasi/` | `berita-index.blade.php`, `berita-detail.blade.php`, `pengumuman.blade.php`, `pengumuman-detail.blade.php`, `agenda.blade.php`, `agenda-detail.blade.php` | Daftar & detail berita (termasuk banner pratinjau internal), pengumuman prioritas, dan agenda kegiatan. |
| `pages/statistik/` | `index.blade.php` | Halaman statistik agregat antar periode dengan grafik Chart.js & toggle tabel aksesibel. |
| `pages/potensi/` | `index.blade.php`, `umkm-index.blade.php`, `umkm-detail.blade.php`, `produk-detail.blade.php` | Ringkasan potensi desa, direktori UMKM, detail usaha, & detail produk lokal. |
| `pages/galeri/` | `index.blade.php`, `album-detail.blade.php`, `video.blade.php` | Daftar album foto, detail album dengan lightbox interaktif, dan halaman video YouTube no-cookie. |
| `pages/dokumen/` | `index.blade.php`, `detail.blade.php` | Daftar arsip regulasi/dokumen publik serta halaman pratinjau metadata & tombol unduh. |
| `pages/pembangunan/` | `_tabs.blade.php`, `index.blade.php`, `realisasi.blade.php`, `realisasi-detail.blade.php`, `anggaran.blade.php` | Modul opsional pembangunan, proyek realisasi fisik, & transparansi APBDes (navigasi tab lokal terisolasi). |
| `pages/layanan/` | `index.blade.php`, `detail.blade.php`, `ppid.blade.php` | Modul opsional panduan syarat layanan loket (tanpa NIK) & Daftar Informasi Publik PPID. |
| `pages/pelayanan/` | `index.blade.php`, `create.blade.php`, `digital-letter.blade.php`, `verify.blade.php`, `pengaduan/index.blade.php` | Katalog & form dinamis 12 surat online, cetak dokumen A4 terisi data pemohon, verifikasi nomor surat, & form pengaduan + ringkasan tindak lanjut teranonim. |
| `pages/seo/` | `sitemap.blade.php`, `sitemap-page.blade.php` | Renderer XML `sitemap.xml` dan halaman Peta Situs HTML. |

---

### 10.5 Pengujian Otomatis (68 Kasus Uji di 17 Berkas) & Pipeline CI/CD

Seluruh skenario regresi, batasan privasi Phase 1, RBAC, alur editorial, pipeline impor, keamanan HTTP/CSP, hingga *backup/restore drill* diuji secara otomatis menggunakan `phpunit/phpunit` (`^12.5.12`).

#### A. Inventori Suite Pengujian (`tests/`)

| Berkas Pengujian | Jumlah Tes | Cakupan Skenario yang Diverifikasi |
|---|---|---|
| [Subfase11FoundationTest.php](../tests/Feature/Subfase11FoundationTest.php) | 4 | Isolasi disk `private` di luar `public/`, konfigurasi guardrail impor & 17 header terlarang, ketiadaan tabel SID terlarang di skema Phase 1, serta registrasi paket inti (`Spatie`, `Excel`, `Purifier`). |
| [Subfase12FoundationAndProfileTest.php](../tests/Feature/Subfase12FoundationAndProfileTest.php) | 12 | Akses publik seluruh profil & kontak tanpa login, redirect & `noindex` rute admin, blokir login admin nonaktif & audit log login, HTTP `403` RBAC, pembaruan profil dinamis & saklar form kontak, sanitasi XSS sambutan, sifat append-only `AuditLog`, kompatibilitas cache database `VillageProfile::current()`, unggah logo & URL portabel `/storage/...`, validasi GeoJSON & render poligon peta, floating pill mobile, serta status jam layanan live. |
| [Subfase13InformationModuleTest.php](../tests/Feature/Subfase13InformationModuleTest.php) | 4 | Penegakan review & sanitasi XSS pada berita, filter pengumuman kedaluwarsa/belum tayang di publik, filter status publikasi agenda, serta larangan hapus kategori berita yang masih dipakai. |
| [Subfase14StatisticsUmkmImportTest.php](../tests/Feature/Subfase14StatisticsUmkmImportTest.php) | 7 | Pelestarian periode historis statistik & penyembunyian snapshot draft, penegakan `public_contact_consent` pada UMKM, penolakan kolom `nik` & ekstensi tak didukung, alur lengkap staging -> preview -> commit -> rollback terkendali, status `pending_review` & larangan timpa periode statistik lama, pencegahan CSV formula injection & unduh template, serta pembaruan inline rincian demografi + auto-mapping fleksibel. |
| [Subfase15GalleryDocumentsSearchSeoTest.php](../tests/Feature/Subfase15GalleryDocumentsSearchSeoTest.php) | 5 | Penyimpanan dokumen privat & visibilitas realtime, album galeri & embed `youtube-nocookie.com`, pencarian lintas modul mengecualikan draft/expired/privat, `/robots.txt`, `/sitemap.xml`, manajemen user/role/setting via RBAC, dan verifikasi akhir nol tabel SID terlarang. |
| [BudgetTransparencyTest.php](../tests/Feature/BudgetTransparencyTest.php) | 3 | Guardrail skema anggaran tanpa tabel terlarang, pembatasan review/publish APBDes bagi `Admin Desa`, serta halaman publik APBDes (KPI, grafik, tabel, switch tahun anggaran, & sitemap). |
| [DevelopmentMonitoringTest.php](../tests/Feature/DevelopmentMonitoringTest.php) | 3 | Guardrail skema `village_works` & `village_work_updates`, alur tambah proyek & progres dengan RBAC, serta filter tahun & toggle modul realisasi publik. |
| [ServiceGuideAndPpidTest.php](../tests/Feature/ServiceGuideAndPpidTest.php) | 3 | Guardrail skema layanan & PPID bebas kolom NIK, kewajiban approval `Editor` sebelum panduan layanan tampil ke publik, serta workflow RBAC & toggle modul PPID. |
| [PrdAlignmentTest.php](../tests/Feature/PrdAlignmentTest.php) | 3 | Detail produk UMKM mengikuti status induk/produk & izin kontak serta masuk pencarian/sitemap, filter berita menurut tahun terbit, dan toggling modul non-Phase-1 tanpa menghapus data. |
| [ProductionHardeningTest.php](../tests/Feature/ProductionHardeningTest.php) | 8 | Header `COOP`, `Permissions-Policy`, & CSP nonced publik tanpa `script-src 'unsafe-inline'`; header `no-store` & CSP admin; HSTS & `upgrade-insecure-requests` saat HTTPS production; jadwal backup cron & `portal:security-check`; cache query beranda & anggaran; mode *click-to-load* peta beranda & kompresi WebP `portal:optimize-images`; konfirmasi penghapusan total tabel & aset aspirasi warga; serta tag `<link rel="canonical">` & `og:url` bersih tanpa query string. |
| [BackupAndRestoreCommandTest.php](../tests/Feature/BackupAndRestoreCommandTest.php) | 1 | Eksekusi end-to-end `portal:backup` menghasilkan arsip ZIP bermuatan DB + berkas public/private + manifest SHA-256, diikuti verifikasi sukses via `portal:restore --verify-only`. |
| [SecurityAuditRemediationTest.php](../tests/Feature/SecurityAuditRemediationTest.php) | 6 | Regression test pasca audit keamanan: blokir bypass publish produk & mutasi anak entitas `Published` (UMKM, APBDes, Statistik, Pembangunan); penolakan Zip Slip & path manifest traversal di `portal:restore`; blokir URL protocol-relative `//` & skema non-`http`/`https` pada PPID & profil sosial; sanitasi fallback popup peta ke `textContent` & pengetatan `img-src` CSP; pengabaian wildcard murni `%%%%` di pencarian & validasi MIME `.xlsx`; serta kebijakan kompleksitas password & larangan eskalasi `Super Admin` oleh role delegasi. |
| [LetterApplicationModuleTest.php](../tests/Feature/LetterApplicationModuleTest.php) | 4 | Verifikasi 12 jenis surat tanpa tabel SID terlarang & penonaktifan pelacakan `/pelayanan/lacak` (`404`); validasi tanggal lahir Indonesia & MIME unggahan ke disk `private` serta enkripsi NIK/KK; hak akses `Operator Data` vs `Admin Desa`/`Editor` (`approve`/`reject` wajib alasan, auto-WhatsApp, cetak template terisi data warga); serta repeater Ahli Waris, editor template, dan toggle modul surat. |
| [VillageComplaintModuleTest.php](../tests/Feature/VillageComplaintModuleTest.php) | 3 | Verifikasi skema `village_complaints` tanpa tabel terlarang & penonaktifan pelacakan `/pelayanan/pengaduan/lacak` (`404`); enkripsi nomor WA pelapor & lampiran privat; RBAC tindak lanjut (`Operator Data` baca saja, `Admin Desa` kelola & unggah bukti privat, `Editor` publikasi ringkasan teranonim tanpa kebocoran catatan internal), serta toggle modul pengaduan. |
| [ExampleTest.php](../tests/Feature/ExampleTest.php) & [Unit/ExampleTest.php](../tests/Unit/ExampleTest.php) | 2 | Smoke test kesiapan beranda (`200`) dan sanity check unit PHPUnit. |

#### B. Pipeline Continuous Integration ([.github/workflows/tests.yml](../.github/workflows/tests.yml))

Setiap `push` maupun `pull_request` ke branch `main` memicu job GitHub Actions pada runner `ubuntu-latest`:

1. Checkout repositori (`actions/checkout@v4`).
2. Setup PHP `8.4` dengan ekstensi `mbstring`, `xml`, `ctype`, `iconv`, `intl`, `pdo_sqlite`, `zip`, `gd` (`shivammathur/setup-php@v2`).
3. Setup Node.js `20` dengan cache `npm` (`actions/setup-node@v4`).
4. Pasang dependensi PHP (`composer install --no-interaction --prefer-dist --no-progress`).
5. Salin `.env.example` ke `.env` dan jalankan `php artisan key:generate`.
6. Pasang & bangun aset Vite produksi (`npm ci && npm run build`).
7. Verifikasi standar format kode PHP (`vendor/bin/pint --test`).
8. Jalankan seluruh suite pengujian (`php artisan test`).

---

### 10.6 Referensi Konfigurasi `.env`, Skrip Build, Checklist Produksi, & Dokumen Pendamping

#### A. Ringkasan Variabel Lingkungan ([.env.example](../.env.example))

| Kelompok | Variabel | Nilai Default / Keterangan Produksi |
|---|---|---|
| **Identitas App** | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | `APP_ENV=production` dan `APP_DEBUG=false` wajib di server produksi; `APP_URL` diawali `https://`. |
| **Lokalisasi** | `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_TIMEZONE` | Diset ke `id`, `id`, `id_ID`, dan `Asia/Jakarta`. |
| **Kredensial Awal** | `INITIAL_SUPERADMIN_USERNAME`, `INITIAL_SUPERADMIN_EMAIL`, `INITIAL_SUPERADMIN_PASSWORD` | Wajib diisi sebelum `db:seed` pertama. Opsional lokal (`APP_ENV=local`): `DEMO_ADMIN_DESA_PASSWORD`, `DEMO_EDITOR_PASSWORD`, `DEMO_OPERATOR_DATA_PASSWORD`. |
| **Database** | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Contoh default `mysql` (`desa_satria_mekar`). SQLite cukup `DB_CONNECTION=sqlite`. |
| **Sesi, Cache, & Queue** | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_SECURE_COOKIE`, `TRUSTED_PROXIES`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `BCRYPT_ROUNDS=12` | Set `SESSION_SECURE_COOKIE=true` saat HTTPS. Isi `TRUSTED_PROXIES` dengan IP reverse proxy / `*` bila memakai Nginx/Cloudflare. |
| **Email / SMTP** | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Gunakan driver `smtp` aktif pada produksi agar fitur *Lupa Password* admin berfungsi. |
| **Anti-Bot Kontak** | `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Keduanya wajib diisi bila `module_contact_form_enabled` hendak diaktifkan. |
| **Privasi, SEO, & Impor** | `STATISTICS_SMALL_CELL_THRESHOLD=5`, `SEO_ALLOW_INDEXING=false`, `IMPORT_MAX_FILE_KB=2048`, `IMPORT_MAX_ROWS=2000`, `IMPORT_CHUNK_SIZE=200` | Ubah `SEO_ALLOW_INDEXING=true` hanya pada domain resmi go-live agar `robots.txt` mengizinkan perayapan. |

#### B. Skrip Proyek ([composer.json](../composer.json) & [package.json](../package.json))

- `composer run setup`: Menginstal dependensi PHP, menyalin `.env.example` bila belum ada, membuat `APP_KEY`, menjalankan migrasi paksa, `npm install`, dan `npm run build`.
- `composer run dev`: Menjalankan server PHP (`php artisan serve`), queue listener, log tailer (`pail`), dan `npm run dev` secara paralel lewat `concurrently`.
- `composer run test`: Membersihkan cache konfigurasi lalu mengeksekusi `php artisan test`.
- `npm run dev` / `npm run build`: Menjalankan Vite dev server (HMR) atau kompilasi aset ter-hash ke `public/build/manifest.json`.

#### C. Checklist Kesiapan Deployment Produksi

1. Pastikan document root web server (Nginx/Apache) diarahkan ke direktori `public/`, **bukan** root repositori, sehingga `.env`, `storage/`, dan `database/` tidak terekspos.
2. Buat symlink penyimpanan publik melalui `php artisan storage:link` dan pastikan `public/private` **tidak pernah** dibuat atau di-link.
3. Isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `INITIAL_SUPERADMIN_PASSWORD`, SMTP, dan opsional Turnstile).
4. Jalankan `php artisan migrate --seed --force` (jangan jalankan `SatriaMekarFullDemoSeeder` di server produksi resmi) serta kompilasi `npm run build`.
5. Jalankan optimasi cache Laravel (`php artisan optimize`) dan validasi konfigurasi produksi lewat `php artisan portal:security-check --strict` hingga seluruh 8 item berstatus `PASS`.
6. Daftarkan cron sistem operasi untuk `php artisan schedule:run` setiap menit agar backup harian (`02:30 WIB`) dan pembersihan token reset (`03:00 WIB`) berjalan otomatis, lalu uji pemulihan berkala memakai `php artisan portal:restore {arsip} --verify-only`.

#### D. Indeks Dokumen Pendamping (`docs/`)

| Dokumen | Fokus & Kegunaan Utama |
|---|---|
| [prd-v1.3.md](prd-v1.3.md) | Spesifikasi kebutuhan produk kanonis Phase 1 (tujuan, cakupan fitur, batasan UU PDP, alur editorial, & kriteria penerimaan). |
| [ui-ux-spec.md](ui-ux-spec.md) | Panduan desain visual, palet warna, tipografi, tata letak responsif desktop/mobile, & arsitektur navigasi tanpa duplikasi. |
| [erd-dan-data-dictionary-phase-1.md](erd-dan-data-dictionary-phase-1.md) | Rancangan ERD dan kamus data awal seluruh kelompok entitas database. |
| [panduan-admin-dan-impor-phase-1.md](panduan-admin-dan-impor-phase-1.md) | Buku panduan operasional harian bagi `Admin Desa`, `Editor`, dan `Operator Data`, termasuk SOP pemakaian wizard impor Excel/CSV. |
| [panduan-operasional-deployment-dan-backup-phase-1.md](panduan-operasional-deployment-dan-backup-phase-1.md) | Prosedur deployment server produksi, konfigurasi web server, backup rutin, serta uji pemulihan (*restore drill*). |
| [checklist-uat-dan-serah-terima-phase-1.md](checklist-uat-dan-serah-terima-phase-1.md) | Daftar uji penerimaan pengguna (*User Acceptance Testing*) dan verifikasi serah terima sistem Phase 1. |
| [subfase-1-1-checklist-dan-inventaris-data.md](subfase-1-1-checklist-dan-inventaris-data.md) | Inventaris kesiapan data resmi desa dan daftar periksa fondasi pra-rilis. |

---

## Lampiran A: Spesifikasi Kolom, Constraint, & Indeks Database Lengkap

Lampiran ini mendokumentasikan spesifikasi kolom aktual berdasarkan seluruh berkas migrasi di `database/migrations/` (55 tabel aktif: 42 tabel domain/admin/audit, 5 tabel Spatie RBAC, dan 8 tabel infrastruktur Laravel).

### Kelompok A — Akun Admin, RBAC, Pengaturan, & Audit Log

#### 1. `admin_users` (`2026_11_27_050001`)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK, Auto Increment |
| `name` | `VARCHAR(150)` | No | — |
| `username` | `VARCHAR(80)` | No | `UNIQUE` |
| `email` | `VARCHAR(190)` | No | `UNIQUE` |
| `password_hash` | `VARCHAR(255)` | No | Hash Bcrypt (`BCRYPT_ROUNDS=12`) |
| `remember_token` | `VARCHAR(100)` | Yes | Nullable |
| `is_active` | `BOOLEAN` | No | `true`, `INDEX` |
| `last_login_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

#### 2. `admin_password_reset_tokens` (`2026_11_27_090001`)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `email` | `VARCHAR(255)` | No | `PRIMARY KEY` |
| `token` | `VARCHAR(255)` | No | Token reset broker `admin_users` |
| `created_at` | `TIMESTAMP` | Yes | Kedaluwarsa 60 menit |

#### 3. Tabel RBAC `spatie/laravel-permission` (`2026_11_27_043239` & `config/permission.php`)
- `permissions` (`id`, `name`, `guard_name`, `description` nullable, timestamps; unik pada `['name', 'guard_name']`).
- `roles` (`id`, `name`, `guard_name`, `description` nullable, timestamps; unik pada `['name', 'guard_name']`).
- `admin_user_permissions` (`permission_id` FK `cascadeOnDelete`, `model_type`, `model_id`; PK komposit `['permission_id', 'model_id', 'model_type']`).
- `admin_user_roles` (`role_id` FK `cascadeOnDelete`, `model_type`, `model_id`; PK komposit `['role_id', 'model_id', 'model_type']`).
- `role_permissions` (`permission_id` FK `cascadeOnDelete`, `role_id` FK `cascadeOnDelete`; PK komposit `['permission_id', 'role_id']`).

#### 4. `site_settings` (`2026_11_27_050003`)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK, Auto Increment |
| `setting_key` | `VARCHAR(100)` | No | `UNIQUE` |
| `setting_value` | `TEXT` | Yes | Nullable |
| `value_type` | `VARCHAR(20)` | No | `'string'` (`string`/`boolean`/`integer`/`json`) |
| `is_public` | `BOOLEAN` | No | `false` |
| `updated_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `updated_at` | `TIMESTAMP` | Yes | Nullable |

#### 5. `audit_logs` (`2026_11_27_050003` — Append-Only)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK, Auto Increment |
| `admin_user_id` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `action` | `VARCHAR(60)` | No | — |
| `entity_type` | `VARCHAR(100)` | No | — |
| `entity_id` | `BIGINT UNSIGNED` | Yes | Nullable |
| `summary` | `VARCHAR(255)` | No | — |
| `old_values_json` | `JSON` | Yes | Disensor via `AuditLogService` |
| `new_values_json` | `JSON` | Yes | Disensor via `AuditLogService` |
| `ip_address` | `VARCHAR(45)` | Yes | IPv4 / IPv6 |
| `user_agent` | `VARCHAR(500)` | Yes | Nullable |
| `created_at` | `TIMESTAMP` | No | `useCurrent()` |

Indeks komposit: `['entity_type', 'entity_id', 'created_at']`, `['admin_user_id', 'created_at']`, dan `['action', 'created_at']`.

#### 6. `media_assets` (`2026_11_27_050002`)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK, Auto Increment |
| `original_name` | `VARCHAR(255)` | No | Nama asli unggahan (terpotong maks 255) |
| `stored_name` | `VARCHAR(255)` | No | UUID + ekstensi terverifikasi |
| `storage_disk` | `VARCHAR(30)` | No | `'public'` (`'public'` atau `'private'`) |
| `storage_path` | `VARCHAR(255)` | No | Path relatif terhadap root disk |
| `mime_type` | `VARCHAR(120)` | No | Hasil inspeksi `finfo` |
| `size_bytes` | `BIGINT UNSIGNED` | No | Ukuran berkas dalam byte |
| `visibility` | `VARCHAR(20)` | No | `'public'` (`'public'` atau `'private'`) |
| `alt_text` | `VARCHAR(255)` | Yes | Nullable |
| `caption` | `VARCHAR(255)` | Yes | Nullable |
| `uploaded_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['storage_disk', 'visibility']`.

---

### Kelompok B — Profil Desa, Sejarah, Visi-Misi, & Kelembagaan (`2026_11_27_050004`)

#### 7. `village_profile`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK, Auto Increment |
| `village_name` | `VARCHAR(120)` | No | — |
| `official_name` | `VARCHAR(180)` | No | — |
| `subdistrict_name`, `regency_name`, `province_name` | `VARCHAR(120)` | No | — |
| `address` | `TEXT` | Yes | Nullable |
| `postal_code` | `VARCHAR(10)` | Yes | Nullable |
| `phone`, `whatsapp` | `VARCHAR(40)` | Yes | Nullable |
| `email` | `VARCHAR(190)` | Yes | Nullable |
| `operational_hours_json`, `social_links_json` | `JSON` | Yes | Nullable |
| `latitude`, `longitude` | `DECIMAL(10,7)` | Yes | Nullable |
| `area_km2` | `DECIMAL(12,4)` | Yes | Nullable |
| `logo_media_id`, `hero_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `updated_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `updated_at` | `TIMESTAMP` | Yes | Nullable |

#### 8. `organizational_positions`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `parent_position_id` | `BIGINT UNSIGNED` | Yes | Self-FK -> `organizational_positions.id` (`restrictOnDelete`) |
| `position_code` | `VARCHAR(40)` | No | `UNIQUE` |
| `position_name` | `VARCHAR(150)` | No | — |
| `unit_name` | `VARCHAR(120)` | Yes | Nullable |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `is_active` | `BOOLEAN` | No | `true` |

#### 9. `village_officials`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `position_id` | `BIGINT UNSIGNED` | No | FK -> `organizational_positions.id` (`restrictOnDelete`) |
| `name` | `VARCHAR(150)` | No | — |
| `bio` | `TEXT` | Yes | Nullable |
| `photo_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `term_start`, `term_end` | `DATE` | Yes | Nullable |
| `display_order` | `SMALLINT UNSIGNED` | No | `0` |
| `is_active` | `BOOLEAN` | No | `true` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'is_active', 'display_order']`.

#### 10. `village_greetings`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `village_official_id` | `BIGINT UNSIGNED` | Yes | FK -> `village_officials.id` (`nullOnDelete`) |
| `speaker_name`, `speaker_title` | `VARCHAR(150)` | No | — |
| `term_label` | `VARCHAR(80)` | Yes | Nullable |
| `headline` | `VARCHAR(200)` | No | — |
| `excerpt` | `VARCHAR(500)` | Yes | Nullable |
| `body` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `photo_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at`, `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `rejection_note` | `TEXT` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'published_at']`.

#### 11. `village_history`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(200)` | No | — |
| `content` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `cover_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `source_note` | `VARCHAR(255)` | Yes | Nullable |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `updated_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

#### 12. `history_milestones`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `village_history_id` | `BIGINT UNSIGNED` | No | FK -> `village_history.id` (`cascadeOnDelete`) |
| `year_label` | `VARCHAR(30)` | No | — |
| `event_title` | `VARCHAR(200)` | No | — |
| `description` | `TEXT` | Yes | Nullable |
| `media_asset_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `status` | `VARCHAR(20)` | No | `'published'` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['village_history_id', 'sort_order']`.

#### 13. `village_visions` & `village_missions`
**`village_visions`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `vision_text` | `TEXT` | No | — |
| `period_start`, `period_end` | `SMALLINT UNSIGNED` | No | Rentang tahun RPJMDes |
| `source_note` | `VARCHAR(255)` | Yes | Nullable |
| `is_current` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'is_current']`.

**`village_missions`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `vision_id` | `BIGINT UNSIGNED` | No | FK -> `village_visions.id` (`cascadeOnDelete`) |
| `mission_text` | `TEXT` | No | — |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `status` | `VARCHAR(20)` | No | `'published'` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['vision_id', 'sort_order']`.

#### 14. `village_boundaries` & `administrative_units`
**`village_boundaries`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `direction` | `VARCHAR(20)` | No | `UNIQUE` (`north`/`south`/`east`/`west`) |
| `neighbor_name` | `VARCHAR(150)` | No | — |
| `neighbor_subdistrict` | `VARCHAR(150)` | Yes | Nullable |
| `source_note` | `VARCHAR(255)` | Yes | Nullable |
| `updated_at` | `TIMESTAMP` | Yes | Nullable |

**`administrative_units`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `parent_id` | `BIGINT UNSIGNED` | Yes | Self-FK -> `administrative_units.id` (`restrictOnDelete`) |
| `unit_type` | `VARCHAR(20)` | No | `DUSUN`, `RW`, atau `RT` |
| `unit_code` | `VARCHAR(30)` | No | `UNIQUE` |
| `unit_name` | `VARCHAR(120)` | No | — |
| `head_name` | `VARCHAR(150)` | Yes | Nullable |
| `head_name_public` | `BOOLEAN` | No | `false` (opt-in tampilan publik) |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `is_active` | `BOOLEAN` | No | `true` |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['unit_type', 'is_active', 'sort_order']`.

---

### Kelompok C — Statistik Agregat (`2026_11_27_070001`)

#### 15. `demographic_snapshots`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `period_year` | `SMALLINT UNSIGNED` | No | Bagian dari `UNIQUE(period_year, period_key)` |
| `period_key` | `VARCHAR(30)` | No | Bagian dari `UNIQUE(period_year, period_key)` |
| `period_date` | `DATE` | No | — |
| `population_total`, `male_total`, `female_total`, `household_total` | `BIGINT UNSIGNED` | Yes | Nullable |
| `source_document_id`, `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `source_note` | `VARCHAR(255)` | No | — |
| `indicator_notes`, `rejection_note` | `TEXT` | Yes | Nullable |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at`, `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks: `UNIQUE(period_year, period_key)` dan `INDEX(status, period_year)`.

#### 16. `demographic_breakdowns`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `snapshot_id` | `BIGINT UNSIGNED` | No | FK -> `demographic_snapshots.id` (`cascadeOnDelete`) |
| `dimension` | `VARCHAR(40)` | No | — |
| `category_name` | `VARCHAR(120)` | No | — |
| `administrative_unit_id` | `BIGINT UNSIGNED` | Yes | FK -> `administrative_units.id` (`restrictOnDelete`) |
| `population_count` | `BIGINT UNSIGNED` | No | — |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |

Constraint unik: `UNIQUE(snapshot_id, dimension, category_name)` (`demo_breakdowns_snapshot_dim_cat_unique`).

---

### Kelompok D — Informasi Publik Desa (`2026_11_27_060001`)

#### 17. `news_categories` & `news_posts`
**`news_categories`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `name` | `VARCHAR(100)` | No | — |
| `slug` | `VARCHAR(120)` | No | `UNIQUE` |
| `description` | `VARCHAR(255)` | Yes | Nullable |
| `is_active` | `BOOLEAN` | No | `true`, `INDEX` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

**`news_posts`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `category_id` | `BIGINT UNSIGNED` | No | FK -> `news_categories.id` (`restrictOnDelete`) |
| `author_id` | `BIGINT UNSIGNED` | No | FK -> `admin_users.id` (`restrictOnDelete`) |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `excerpt` | `VARCHAR(500)` | Yes | Nullable |
| `body` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `thumbnail_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `is_featured` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at`, `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `rejection_note` | `TEXT` | Yes | Nullable |
| `meta_title` | `VARCHAR(160)` | Yes | Nullable |
| `meta_description` | `VARCHAR(300)` | Yes | Nullable |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['status', 'published_at', 'is_featured']`.

#### 18. `announcements` & `events`
**`announcements`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `content` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `priority` | `VARCHAR(20)` | No | `'info'` (`penting`/`info`) |
| `attachment_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `starts_at`, `ends_at` | `TIMESTAMP` | Yes | Jendela tayang otomatis |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `rejection_note` | `TEXT` | Yes | Nullable |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['status', 'starts_at', 'ends_at', 'priority']`.

**`events`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `description` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `starts_at` | `TIMESTAMP` | No | Waktu mulai kegiatan |
| `ends_at` | `TIMESTAMP` | Yes | Nullable |
| `location` | `VARCHAR(200)` | Yes | Nullable |
| `organizer_name` | `VARCHAR(150)` | Yes | Nullable |
| `event_status` | `VARCHAR(20)` | No | `'upcoming'` |
| `publish_status` | `VARCHAR(20)` | No | `'draft'` |
| `cover_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `related_news_id` | `BIGINT UNSIGNED` | Yes | FK -> `news_posts.id` (`nullOnDelete`) |
| `created_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['publish_status', 'event_status', 'starts_at']`.

### Kelompok E — Potensi Desa & Direktori UMKM (`2026_11_27_070001`)

#### 19. `potential_categories` & `village_potentials`
**`potential_categories`:** `id` (PK), `name` (`VARCHAR(100)`), `slug` (`VARCHAR(120)`, `UNIQUE`), `description` (`VARCHAR(255)` nullable), `is_active` (`BOOLEAN` default `true`, `INDEX`), timestamps.

**`village_potentials`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `category_id` | `BIGINT UNSIGNED` | No | FK -> `potential_categories.id` (`restrictOnDelete`) |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `description` | `LONGTEXT` | No | Disanitasi `HtmlSanitizerService` |
| `location` | `VARCHAR(200)` | Yes | Nullable |
| `administrative_unit_id` | `BIGINT UNSIGNED` | Yes | FK -> `administrative_units.id` (`restrictOnDelete`) |
| `latitude`, `longitude` | `DECIMAL(10,7)` | Yes | Nullable |
| `cover_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `source_note` | `VARCHAR(255)` | Yes | Nullable |
| `is_featured` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['status', 'category_id', 'is_featured']`.

#### 20. `business_categories`, `business_profiles`, & `business_products`
- **`business_categories`:** `id` (PK), `name` (`VARCHAR(100)`), `slug` (`VARCHAR(120)`, `UNIQUE`), `is_active` (`BOOLEAN` default `true`, `INDEX`), timestamps.
- **`business_profiles`:**
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `category_id` | `BIGINT UNSIGNED` | No | FK -> `business_categories.id` (`restrictOnDelete`) |
| `business_code` | `VARCHAR(50)` | Yes | `UNIQUE` |
| `business_name` | `VARCHAR(180)` | No | — |
| `slug` | `VARCHAR(200)` | No | `UNIQUE` |
| `description` | `TEXT` | Yes | Nullable |
| `owner_display_name` | `VARCHAR(120)` | No | — |
| `administrative_unit_id` | `BIGINT UNSIGNED` | No | FK -> `administrative_units.id` (`restrictOnDelete`) |
| `public_phone` | `VARCHAR(40)` | Yes | Hanya ditampilkan bila `public_contact_consent = true` |
| `public_contact_consent` | `BOOLEAN` | No | `false` |
| `consent_note` | `VARCHAR(255)` | Yes | Wajib jika consent aktif |
| `cover_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `is_featured`, `is_active` | `BOOLEAN` | No | `false` / `true` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['status', 'is_active', 'category_id', 'administrative_unit_id', 'is_featured']` (`business_profiles_catalog_idx`).

- **`business_products`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `business_id` | `BIGINT UNSIGNED` | No | FK -> `business_profiles.id` (`cascadeOnDelete`) |
| `product_name` | `VARCHAR(180)` | No | — |
| `slug` | `VARCHAR(200)` | No | `UNIQUE` |
| `description` | `TEXT` | Yes | Nullable |
| `packaging_info`, `certification_note` | `VARCHAR(150)` | Yes | Nullable |
| `price_label` | `VARCHAR(80)` | Yes | Teks harga informatif (bukan transaksi) |
| `price_updated_at` | `DATE` | Yes | Nullable |
| `media_asset_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `is_featured` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `import_batch_id` | `BIGINT UNSIGNED` | Yes | `INDEX` |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['business_id', 'status', 'is_featured']`.

---

### Kelompok F — Galeri Foto, Video Desa, & Dokumen Publik (`2026_11_27_080001`)

#### 21. `gallery_albums` & `gallery_items`
**`gallery_albums`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `description` | `TEXT` | Yes | Nullable |
| `category` | `VARCHAR(80)` | Yes | Nullable |
| `event_date` | `DATE` | Yes | Nullable |
| `location` | `VARCHAR(200)` | Yes | Nullable |
| `cover_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks: `['status', 'event_date']`.

**`gallery_items`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `album_id` | `BIGINT UNSIGNED` | No | FK -> `gallery_albums.id` (`cascadeOnDelete`) |
| `media_asset_id` | `BIGINT UNSIGNED` | No | FK -> `media_assets.id` (`restrictOnDelete`) |
| `caption` | `VARCHAR(255)` | Yes | Nullable |
| `alt_text` | `VARCHAR(255)` | No | Wajib untuk aksesibilitas WCAG 2.1 AA |
| `photographer_credit` | `VARCHAR(120)` | Yes | Nullable |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `created_at` | `TIMESTAMP` | No | `useCurrent()` |

Indeks: `['album_id', 'sort_order']`.

#### 22. `village_videos`
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `description` | `TEXT` | Yes | Nullable |
| `provider` | `VARCHAR(30)` | No | `'youtube'` |
| `external_url` | `VARCHAR(500)` | No | Diverifikasi oleh `extractYoutubeId()` |
| `embed_id` | `VARCHAR(100)` | No | ID YouTube 11-karakter -> `youtube-nocookie.com` |
| `thumbnail_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`restrictOnDelete`) |
| `duration_seconds` | `INT UNSIGNED` | Yes | Nullable |
| `is_featured` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['status', 'is_featured', 'published_at']`.

#### 23. `document_categories` & `public_documents`
- **`document_categories`:** `id` (PK), `name` (`VARCHAR(100)`), `slug` (`VARCHAR(120)`, `UNIQUE`), `description` (`VARCHAR(255)` nullable), `is_active` (`BOOLEAN` default `true`, `INDEX`).
- **`public_documents`:**
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `category_id` | `BIGINT UNSIGNED` | No | FK -> `document_categories.id` (`restrictOnDelete`) |
| `media_asset_id` | `BIGINT UNSIGNED` | No | FK -> `media_assets.id` (`restrictOnDelete`, wajib disk `private`) |
| `title` | `VARCHAR(200)` | No | — |
| `slug` | `VARCHAR(220)` | No | `UNIQUE` |
| `document_number` | `VARCHAR(100)` | Yes | Nullable |
| `description` | `TEXT` | Yes | Nullable |
| `document_year` | `SMALLINT UNSIGNED` | No | — |
| `document_date` | `DATE` | Yes | Nullable |
| `visibility` | `VARCHAR(20)` | No | `'private'` (`'private'` atau `'public'`) |
| `is_featured` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'draft'` |
| `published_at`, `reviewed_at` | `TIMESTAMP` | Yes | Nullable |
| `download_count` | `BIGINT UNSIGNED` | No | `0` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `rejection_note` | `TEXT` | Yes | Nullable |
| `created_at`, `updated_at`, `deleted_at` | `TIMESTAMP` | Yes | Standard timestamps + `SoftDeletes` |

Indeks komposit: `['visibility', 'status', 'document_year', 'category_id', 'is_featured']` (`public_documents_catalog_idx`).

---

### Kelompok G — Pipeline Impor & Pelacakan Rollback (`2026_11_27_070002`)

#### 24. `import_templates`, `import_batches`, `import_staging_rows`, & `import_batch_changes`
- **`import_templates`:** `id` (PK), `dataset_key` (`VARCHAR(60)`), `template_version` (`VARCHAR(20)` default `'1.0'`), `schema_json` (`JSON`), `mapping_preset_json` (`JSON` nullable), `is_active` (`BOOLEAN` default `true`), `updated_at`. Constraint unik: `UNIQUE(dataset_key, template_version)`.
- **`import_batches`:**
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `dataset_key` | `VARCHAR(60)` | No | `ImportDatasetKey` |
| `source_filename` | `VARCHAR(255)` | No | — |
| `source_storage_path` | `VARCHAR(255)` | No | Disimpan di disk `private` (`imports/YYYY/MM`) |
| `uploaded_by` | `BIGINT UNSIGNED` | No | FK -> `admin_users.id` (`restrictOnDelete`) |
| `committed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `status` | `VARCHAR(30)` | No | `'uploaded'` (`ImportBatchStatus`) |
| `duplicate_policy` | `VARCHAR(20)` | No | `'skip'` (`'skip'` atau `'update'`) |
| `mapping_json` | `JSON` | Yes | Pemetaan field target -> header sumber |
| `total_rows`, `valid_rows`, `invalid_rows`, `inserted_rows`, `updated_rows`, `skipped_rows` | `INT UNSIGNED` | No | `0` |
| `committed_at`, `rolled_back_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['dataset_key', 'status', 'created_at']`.

- **`import_staging_rows`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `batch_id` | `BIGINT UNSIGNED` | No | FK -> `import_batches.id` (`cascadeOnDelete`) |
| `row_number` | `INT UNSIGNED` | No | Bagian dari `UNIQUE(batch_id, row_number)` |
| `raw_data_json` | `JSON` | No | Baris mentah sesuai header unggahan |
| `normalized_data_json` | `JSON` | Yes | Hasil normalisasi pasca mapping & validasi |
| `validation_errors_json` | `JSON` | Yes | Daftar pesan galat validasi baris |
| `row_action` | `VARCHAR(20)` | No | `'error'` (`insert`/`update`/`skip`/`error`) |
| `row_status` | `VARCHAR(20)` | No | `'invalid'` (`valid`/`invalid`) |

- **`import_batch_changes`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `batch_id` | `BIGINT UNSIGNED` | No | FK -> `import_batches.id` (`cascadeOnDelete`) |
| `entity_type` | `VARCHAR(100)` | No | FQCN model target |
| `entity_id` | `BIGINT UNSIGNED` | No | ID record yang disisipkan/diperbarui |
| `change_type` | `VARCHAR(20)` | No | `'inserted'` atau `'updated'` |
| `before_snapshot_json` | `JSON` | Yes | Snapshot record sebelum update untuk rollback |
| `applied_at` | `TIMESTAMP` | No | Referensi deteksi modifikasi manual pasca commit |

Indeks komposit: `['batch_id', 'entity_type', 'entity_id']`.

---

### Kelompok H & I — Kontak Opsional & Modul Lanjutan Opsional

#### 25. `contact_messages` (`2026_11_27_050005`)
| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `sender_name` | `VARCHAR(120)` | No | — |
| `sender_contact` | `VARCHAR(150)` | No | — |
| `subject` | `VARCHAR(180)` | No | — |
| `message` | `TEXT` | No | Dibersihkan dengan `strip_tags` |
| `privacy_consent` | `BOOLEAN` | No | `false` |
| `status` | `VARCHAR(20)` | No | `'unread'`, `INDEX` |
| `handled_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `ip_hash` | `VARCHAR(64)` | Yes | SHA-256 IP + `APP_KEY` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

#### 26. `budget_reports` & `budget_entries` (`2026_12_03_000001`)
**`budget_reports`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `fiscal_year` | `SMALLINT UNSIGNED` | No | `UNIQUE` |
| `title` | `VARCHAR(180)` | No | — |
| `source_note` | `VARCHAR(255)` | No | — |
| `realization_cutoff_date` | `DATE` | Yes | Nullable |
| `notes`, `rejection_note` | `TEXT` | Yes | Nullable |
| `status` | `VARCHAR(32)` | No | `'draft'`, `INDEX` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at`, `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

**`budget_entries`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `budget_report_id` | `BIGINT UNSIGNED` | No | FK -> `budget_reports.id` (`cascadeOnDelete`) |
| `section` | `VARCHAR(24)` | No | `INDEX` (`revenue`/`expenditure`/`financing`) |
| `category_name` | `VARCHAR(150)` | No | Bagian dari unique komposit |
| `budget_amount`, `realized_amount` | `BIGINT UNSIGNED` | No | `0` |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Constraint unik: `UNIQUE(budget_report_id, section, category_name)` (`budget_entries_report_section_category_unique`).

#### 27. `village_works` & `village_work_updates` (`2026_12_05_000001`)
**`village_works`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `fiscal_year` | `SMALLINT UNSIGNED` | No | — |
| `budget_report_id` | `BIGINT UNSIGNED` | Yes | FK -> `budget_reports.id` (`nullOnDelete`) |
| `administrative_unit_id` | `BIGINT UNSIGNED` | Yes | FK -> `administrative_units.id` (`nullOnDelete`) |
| `title` | `VARCHAR(180)` | No | — |
| `slug` | `VARCHAR(200)` | No | `UNIQUE` |
| `sector` | `VARCHAR(100)` | No | — |
| `location_note` | `VARCHAR(200)` | No | — |
| `executor_name`, `funding_source` | `VARCHAR(120)` | No | — |
| `budget_amount`, `realized_amount` | `BIGINT UNSIGNED` | No | `0` |
| `physical_progress_pct` | `TINYINT UNSIGNED` | No | `0` |
| `work_status` | `VARCHAR(24)` | No | `'planned'` (`VillageWorkStatus`) |
| `start_date`, `target_end_date`, `completed_date` | `DATE` | Yes | Nullable |
| `description`, `rejection_note` | `TEXT` | Yes | Nullable |
| `before_media_id`, `after_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`nullOnDelete`) |
| `status` | `VARCHAR(24)` | No | `'draft'` |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `reviewed_at`, `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'fiscal_year']` dan `['work_status', 'fiscal_year']`.

**`village_work_updates`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `village_work_id` | `BIGINT UNSIGNED` | No | FK -> `village_works.id` (`cascadeOnDelete`) |
| `report_date` | `DATE` | No | — |
| `progress_pct` | `TINYINT UNSIGNED` | No | `0..100` |
| `spent_amount` | `BIGINT UNSIGNED` | No | `0` |
| `summary` | `VARCHAR(255)` | No | — |
| `photo_media_id` | `BIGINT UNSIGNED` | Yes | FK -> `media_assets.id` (`nullOnDelete`) |
| `recorded_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['village_work_id', 'report_date']`.

#### 28. `public_service_guides` & `ppid_information_items` (`2026_12_05_000003`)
**`public_service_guides`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(180)` | No | — |
| `slug` | `VARCHAR(200)` | No | `UNIQUE` |
| `category` | `VARCHAR(60)` | No | `ServiceGuideCategory` |
| `summary` | `VARCHAR(500)` | No | — |
| `requirements_json`, `steps_json` | `JSON` | No | Daftar syarat & langkah (tanpa NIK) |
| `estimated_duration` | `VARCHAR(100)` | No | — |
| `fee_note` | `VARCHAR(120)` | No | — |
| `service_hours` | `VARCHAR(150)` | Yes | Nullable |
| `form_document_id` | `BIGINT UNSIGNED` | Yes | FK -> `public_documents.id` (`nullOnDelete`) |
| `sort_order` | `SMALLINT UNSIGNED` | No | `0` |
| `status` | `VARCHAR(24)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_by`, `reviewed_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'category', 'sort_order']`.

**`ppid_information_items`:**

| Kolom | Tipe & Panjang | Null | Default / Constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | PK |
| `title` | `VARCHAR(180)` | No | — |
| `slug` | `VARCHAR(200)` | No | `UNIQUE` |
| `classification` | `VARCHAR(40)` | No | `PpidClassification` (`periodic`/`immediate`/`everytime`) |
| `responsible_unit` | `VARCHAR(120)` | No | — |
| `summary` | `TEXT` | No | — |
| `document_id` | `BIGINT UNSIGNED` | Yes | FK -> `public_documents.id` (`nullOnDelete`) |
| `external_url` | `VARCHAR(500)` | Yes | URL `http`/`https` atau path `/` |
| `published_year` | `SMALLINT UNSIGNED` | No | — |
| `status` | `VARCHAR(24)` | No | `'draft'` |
| `published_at` | `TIMESTAMP` | Yes | Nullable |
| `created_by` | `BIGINT UNSIGNED` | Yes | FK -> `admin_users.id` (`nullOnDelete`) |
| `created_at`, `updated_at` | `TIMESTAMP` | Yes | Standard timestamps |

Indeks komposit: `['status', 'classification', 'published_year']`.

---

### Kelompok J — Tabel Infrastruktur Laravel (`0001_01_01_000000` – `0001_01_01_000002`)

| Tabel | Fungsi Operasional dalam Portal |
|---|---|
| `users`, `password_reset_tokens` | Tabel bawaan kerangka Laravel (tidak digunakan untuk autentikasi publik maupun admin). |
| `sessions` | Penyimpanan sesi terautentikasi guard `admin` (`user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) dan target penghapusan sesi paksa saat reset password/nonaktif admin. |
| `cache`, `cache_locks` | Persistensi `site_settings.all`, `village_profile.current_payload`, `spatie.permission.cache`, dan `home.static.v*` / `budget.public.v*` saat `CACHE_STORE=database`. |
| `jobs`, `job_batches`, `failed_jobs` | Antrean latar belakang Laravel (`QUEUE_CONNECTION=database`). |

---

## Lampiran B: Katalog Model Eloquent, Relasi, Scope, & Helper Domain (51 Model)

Seluruh logika domain di `app/Models/` dikelompokkan berdasarkan perannya agar query publik dan mutasi admin berjalan konsisten:

| Model (`App\Models\...`) | Tabel | Traits / Properti Khusus | Scope, Relasi, & Helper Domain Utama |
|---|---|---|---|
| `AdminUser` | `admin_users` | `HasFactory`, `HasRoles`, `Notifiable`, `CanResetPassword`; `$guard_name = 'admin'` | `getAuthPasswordName()` (`password_hash`), `getAuthPassword()`, `guardName()`. |
| `User` | `users` | Model bawaan kerangka Laravel | Tidak dipakai untuk autentikasi warga pada Phase 1. |
| `SiteSetting` | `site_settings` | `CREATED_AT = null`, auto-forget cache `site_settings.all` | `updater()`, `typedValue()`, `allCached()`, `getValue()`, `isEnabled()`. |
| `AuditLog` | `audit_logs` | `$timestamps = false`; hook `updating` & `deleting` melempar `LogicException` | `actor()` (`BelongsTo AdminUser`). |
| `MediaAsset` | `media_assets` | Cast `size_bytes` ke `integer` | `uploader()`, `publicUrl()` (mengembalikan `null` bila bukan disk `public`), `humanSize()`. |
| `VillageProfile` | `village_profile` | `CREATED_AT = null`; auto-forget cache `village_profile.current_payload` | `logoMedia()`, `heroMedia()`, `updater()`, `current()` (rekonstruksi `newFromBuilder` tahan Laravel 13 cache), `forgetCache()`. |
| `OrganizationalPosition` | `organizational_positions` | `$timestamps = false` | `parent()`, `children()`, `officials()`. |
| `VillageOfficial` | `village_officials` | Cast `status` -> `ContentStatus` | `position()`, `photoMedia()`. |
| `VillageGreeting` | `village_greetings` | Cast `status` -> `ContentStatus` | `scopePublished()`, `official()`, `photoMedia()`, `creator()`, `reviewer()`. |
| `VillageHistory` | `village_history` | Cast `status` -> `ContentStatus` | `coverMedia()`, `milestones()`, `updater()`, `reviewer()`. |
| `HistoryMilestone` | `history_milestones` | Cast `status` -> `ContentStatus` | `history()`, `mediaAsset()`. |
| `VillageVision` | `village_visions` | Cast `status` -> `ContentStatus`, `is_current` -> `boolean` | `missions()`, `creator()`, `reviewer()`. |
| `VillageMission` | `village_missions` | Cast `status` -> `ContentStatus` | `vision()`. |
| `VillageBoundary` | `village_boundaries` | Cast `direction` -> `BoundaryDirection` | Data 4 mata angin batas administratif desa. |
| `AdministrativeUnit` | `administrative_units` | Cast `unit_type` -> `AdministrativeUnitType`, `head_name_public` -> `boolean` | `parent()`, `children()` (pohon Dusun → RW → RT terurut `sort_order`). |
| `ContactMessage` | `contact_messages` | Cast `privacy_consent` -> `boolean` | `handler()` (`BelongsTo AdminUser`). |
| `NewsCategory` | `news_categories` | Unique slug helper | `posts()` (`HasMany NewsPost`), `generateUniqueSlug()`. |
| `NewsPost` | `news_posts` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublished()` (`status = published` & `published_at <= now()`), `category()`, `author()`, `reviewer()`, `thumbnailMedia()`, `displayExcerpt()`, `displayMetaTitle()`, `displayMetaDescription()`, `generateUniqueSlug()`. |
| `Announcement` | `announcements` | `SoftDeletes`; cast `priority` & `status` | `scopeActivePublic()` (aktif sesuai `starts_at`–`ends_at`), `isCurrentlyActive()`, `attachmentMedia()`, `creator()`, `reviewer()`, `generateUniqueSlug()`. |
| `Event` | `events` | `SoftDeletes`; cast `event_status` & `publish_status` | `scopePublished()`, `coverMedia()`, `relatedNews()`, `creator()`, `generateUniqueSlug()`. |
| `DemographicSnapshot` | `demographic_snapshots` | Cast `status` -> `ContentStatus` | `scopePublished()`, `breakdowns()`, `creator()`, `reviewer()`, `periodLabel()`, `malePercentage()`, `femalePercentage()`. |
| `DemographicBreakdown` | `demographic_breakdowns` | Cast `dimension` -> `DemographicDimension` | `snapshot()`, `administrativeUnit()`. |
| `PotentialCategory` | `potential_categories` | Unique slug helper | `potentials()`, `generateUniqueSlug()`. |
| `VillagePotential` | `village_potentials` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublished()`, `category()`, `administrativeUnit()`, `coverMedia()`, `generateUniqueSlug()`. |
| `BusinessCategory` | `business_categories` | Unique slug helper | `businesses()`, `generateUniqueSlug()`. |
| `BusinessProfile` | `business_profiles` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublishedPublic()`, `visiblePublicPhone()`, `whatsappHref()` (`https://wa.me/62...` hanya jika consent aktif), `category()`, `administrativeUnit()`, `coverMedia()`, `products()`, `generateUniqueSlug()`. |
| `BusinessProduct` | `business_products` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublished()`, `business()`, `mediaAsset()`, `generateUniqueSlug()`. |
| `GalleryAlbum` | `gallery_albums` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublished()`, `coverMedia()`, `items()`, `creator()`, `displayCoverUrl()`, `generateUniqueSlug()`. |
| `GalleryItem` | `gallery_items` | `UPDATED_AT = null` | `album()`, `mediaAsset()`. |
| `VillageVideo` | `village_videos` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublished()`, `thumbnailMedia()`, `creator()`, `embedUrl()` (`youtube-nocookie.com`), `thumbnailUrl()`, `formattedDuration()`, `extractYoutubeId()`, `generateUniqueSlug()`. |
| `DocumentCategory` | `document_categories` | `$timestamps = false` | `documents()`, `generateUniqueSlug()`. |
| `PublicDocument` | `public_documents` | `SoftDeletes`; cast `status` -> `ContentStatus` | `scopePublishedPublic()`, `isDownloadableByPublic()`, `category()`, `mediaAsset()`, `creator()`, `reviewer()`, `fileExtensionLabel()`, `generateUniqueSlug()`. |
| `ImportTemplate` | `import_templates` | Cast `schema_json` & `mapping_preset_json` -> `array` | Definisi skema kolom versi `1.0`. |
| `ImportBatch` | `import_batches` | Cast `dataset_key` & `status` ke enum | `uploader()`, `committer()`, `stagingRows()`, `changes()`. |
| `ImportStagingRow` | `import_staging_rows` | `$timestamps = false`; cast JSON -> `array` | `batch()`. |
| `ImportBatchChange` | `import_batch_changes` | `$timestamps = false`; cast `before_snapshot_json` -> `array` | `batch()`. |
| `BudgetReport` | `budget_reports` | Cast `status` -> `ContentStatus` | `scopePublished()`, `entries()`, `creator()`, `reviewer()`, `entriesFor()`, `totalBudget()`, `totalRealized()`, `surplusDeficitBudget()`, `surplusDeficitRealized()`, `percentageOf()`, `formatCompactIdr()`, `formatFullIdr()`. |
| `BudgetEntry` | `budget_entries` | Cast `section` -> `BudgetSection` | `report()`, `realizationPercentage()`. |
| `VillageWork` | `village_works` | Cast `work_status` & `status` ke enum | `scopePublished()`, `budgetReport()`, `administrativeUnit()`, `beforeMedia()`, `afterMedia()`, `creator()`, `reviewer()`, `updates()`, `budgetRealizationPct()`, `generateUniqueSlug()`. |
| `VillageWorkUpdate` | `village_work_updates` | Cast `report_date` -> `date` | `work()`, `photoMedia()`, `recorder()`. |
| `PublicServiceGuide` | `public_service_guides` | Cast `category` & `status` ke enum, JSON -> `array` | `scopePublished()`, `formDocument()`, `creator()`, `reviewer()`, `generateUniqueSlug()`. |
| `PpidInformationItem` | `ppid_information_items` | Cast `classification` & `status` ke enum | `scopePublished()`, `document()`, `creator()`, `generateUniqueSlug()`. |
| `LetterType` | `letter_types` | Cast `form_schema_json` -> `array` | `requirements()`, `templates()`, `activeTemplate()`, `applications()`, `scopeActive()`, `fieldDefinitions()`. |
| `LetterRequirement` | `letter_requirements` | Urutan `sort_order` | `letterType()`, `documents()`. |
| `LetterTemplate` | `letter_templates` | Versi template & format penomoran | `letterType()`, `updater()`. |
| `LetterApplication` | `letter_applications` | `SoftDeletes`; NIK/KK terenkripsi + HMAC | `letterType()`, `dataItems()`, `documents()`, `histories()`, `signedDocumentMedia()`, `decryptedNik()`, `decryptedKk()`, `maskedNik()`, `whatsappHref()`. |
| `LetterApplicationData` | `letter_application_data` | Cast `value_json` -> `array` | `application()`. |
| `LetterDocument` | `letter_documents` | Cast `verification_status` -> `LetterDocumentStatus` | `application()`, `requirement()`, `mediaAsset()`, `verifier()`. |
| `LetterStatusHistory` | `letter_status_histories` | `$timestamps = false` | `application()`, `actor()`. |
| `VillageComplaint` | `village_complaints` | `SoftDeletes`; nomor WA terenkripsi + HMAC | `administrativeUnit()`, `attachmentMedia()`, `resolutionMedia()`, `handler()`, `logs()`, `decryptedPhone()`, `maskedPhone()`, `publicReporterLabel()`, `whatsappHref()`. |
| `VillageComplaintLog` | `village_complaint_logs` | `$timestamps = false` | `complaint()`, `actor()`. |

---

## Lampiran C: Alur Eksekusi End-to-End Skenario Kritis

Bagian ini merangkum urutan eksekusi lintas lapisan (*middleware -> controller -> service -> database/storage -> audit/cache*) pada empat alur operasional utama:

### C.1 Alur Autentikasi Admin & Perlindungan Sesi

```mermaid
sequenceDiagram
    actor Admin
    participant MW as AdminSecurityHeaders & Throttle
    participant Auth as Admin\AuthController
    participant Active as EnsureAdminIsActive
    participant DB as DB (admin_users, sessions, audit_logs)

    Admin->>MW: POST /admin/login (username, password)
    MW->>MW: Cek throttle:admin-login (maks 5/menit per username|IP)
    MW->>Auth: Validasi LoginRequest
    Auth->>DB: Auth::guard('admin')->attempt()
    alt Kredensial salah
        Auth->>DB: audit.record('login_failed')
        Auth-->>Admin: Redirect kembali dengan error generik
    else Akun tidak aktif (is_active = false)
        Auth->>DB: Logout + invalidate sesi + audit.record('login_blocked_inactive')
        Auth-->>Admin: Tolak login
    else Berhasil & Aktif
        Auth->>DB: Regenerate session, update last_login_at, audit.record('login_success')
        Auth-->>Admin: Redirect /admin (Dashboard)
    end
    Admin->>Active: Request berikutnya ke /admin/*
    Active->>DB: Pastikan is_active tetap true
```

### C.2 Alur Penyusunan, Review, & Publikasi Konten Berita

1. **Penyusunan oleh `Admin Desa`:** Mengakses `/admin/berita/buat` (`permission:news.create`). Saat mengirim `POST /admin/berita`, `SaveNewsPostRequest` memvalidasi bidang & thumbnail (`<= 4 MB`). Meskipun user mengirim `workflow_action = publish`, `ContentWorkflowService::resolveTargetStatus()` mendeteksi ketiadaan izin `news.publish` dan menurunkan status ke `pending_review`.
2. **Pemrosesan Konten & Media:** `MediaStorageService::uploadPublicImage()` memverifikasi MIME dengan `finfo`, mengompresi ke WebP bila ukuran `>= 80 KiB`, dan mencatat `MediaAsset`. `HtmlSanitizerService::clean()` memfilter HTML lewat profil `editorial`.
3. **Pratinjau & Persetujuan oleh `Editor`:** `Editor` membuka tautan internal `/admin/berita/{news}/preview` (memiliki header `X-Robots-Tag: noindex, nofollow`), lalu mengirim `POST /admin/berita/{news}/review` dengan `decision = approve`. `ContentWorkflowService::resolveReviewAction()` mengubah status menjadi `published` dan mengisi `reviewed_by`, `reviewed_at`, serta `published_at`.
4. **Invalidasi Cache Otomatis:** Hook `NewsPost::saved` pada `AppServiceProvider` memanggil `PublicPageCache::bumpHome()`, sehingga kunjungan berikutnya ke `/` langsung menyajikan berita terbaru beserta cache statistik beranda baru.

### C.3 Alur Unggah & Unduh Dokumen Publik Terisolasi

1. **Unggah Privat:** Pada `/admin/dokumen`, `Admin\DocumentController::store()` memvalidasi file (`pdf`/`docx`/`xlsx` maks `10 MB`) dan memanggil `MediaStorageService::uploadPrivateDocument()`, yang menyimpan berkas ke `storage/app/private/documents/YYYY/MM/{uuid}.{ext}` (`storage_disk = 'private'`, `visibility = 'private'`).
2. **Persetujuan Publikasi:** Selama berstatus `draft` atau `pending_review`, kolom `public_documents.visibility` tetap terkunci `'private'`. Saat `Editor` menyetujui lewat `review()`, `status` berubah menjadi `published` dan `visibility` menjadi `'public'`.
3. **Permintaan Unduhan Publik:** Pengunjung mengakses `GET /dokumen-publik/{slug}/unduh` (`throttle:public-download` maks `30/menit`). `Public\DocumentController::download()` mengecek `$document->isDownloadableByPublic()` (`status = Published`, `visibility = 'public'`, `storage_disk = 'private'`), memastikan berkas ada di disk `private`, menaikkan `download_count`, dan men-stream respons dengan `X-Content-Type-Options: nosniff` dan `X-Robots-Tag: noindex, nofollow`.

### C.4 Alur Impor Excel/CSV, Staging, & Rollback Deterministik

1. **Unggah & Pemeriksaan Privasi Awal:** `Operator Data` memilih `ImportDatasetKey` dan mengunggah berkas `.xlsx`/`.csv` (`<= 2048 KB`, `<= 2000 baris`). `SpreadsheetImportReader` mengecek MIME via `finfo`, memindai arsip `.xlsx` terhadap path traversal dan batas dekompresi `25 MB`, memblokir file bila terdapat salah satu dari 17 header pribadi UU PDP (`nik`, `kk`, `dtks`, dll.), lalu menyalin berkas ke `storage/app/private/imports` dan mengisi `import_staging_rows` per chunk `200` baris.
2. **Mapping & Validasi Pratinjau:** Pada tahap mapping, sinonim header Indonesia dipetakan otomatis ke kolom template; `DatasetValidatorService` memeriksa konsistensi tipe, tanggal serial Excel, kode wilayah induk, serta duplikasi kunci dan menghitung rekap `insert`/`update`/`skip`/`error`.
3. **Commit & Rollback:** Ketika `invalid_rows === 0`, `ImportCommitService::commit()` menuliskan baris valid ke tabel target (berstatus `pending_review` untuk dataset editorial/statistik), sambil menyimpan `before_snapshot_json` dan `applied_at` ke `import_batch_changes`. Jika suatu saat batch harus dibatalkan, `ImportRollbackService::rollback()` mengembalikan snapshot lama atau menghapus record sisipan—dan menolak rollback otomatis bila salah satu baris sudah terlanjur berstatus `Published` atau diubah manual setelah `applied_at`.

### C.5 Alur Pengajuan Surat Online, Keputusan Admin, WhatsApp, & Cetak Template

1. **Pengajuan Warga (Tanpa Login & Tanpa Pelacakan):** Warga memilih 1 dari 12 jenis surat di `/pelayanan/pengajuan-surat`, mengisi data pemohon dan formulir dinamis (termasuk repeater ahli waris bila `SKAW`), serta mengunggah berkas PDF/JPG/PNG. `LetterApplicationService::submit()` mengenkripsi NIK/KK (`Crypt::encryptString`), menyimpan berkas ke disk `private/letter-documents`, lalu mengarahkan kembali ke `/pelayanan/pengajuan-surat` dengan banner konfirmasi tanpa pelacakan publik (`/pelayanan/lacak` ditutup dengan `404`).
2. **Keputusan Admin (`Approve` / `Reject`):** Petugas membuka `/admin/surat/{id}`, mengunduh lampiran warga dari disk `private`, lalu memilih **Setujui** atau **Tolak** (wajib mengisi `rejection_reason`).
3. **Otomasi Template, WhatsApp, & Cetak A4:** Saat disetujui, `LetterTemplateRendererService` menerbitkan nomor surat resmi dan mengisi template dengan data pemohon (ter-escape XSS `e()`), `WhatsappNotificationService` langsung mengirim pesan via gateway (jika `webhook_gateway`) atau menyiapkan tautan `wa.me` siap klik untuk mengabari warga mengambil surat, dan `/admin/surat/{id}/cetak` menyajikan surat resmi A4 siap cetak.

### C.6 Alur Pengaduan Masyarakat & Ringkasan Publik Teranonim

1. **Penyampaian Aduan Warga:** Melalui `POST /pelayanan/pengaduan` (`throttle:complaint-submit`), warga mengirim judul, kategori, wilayah, uraian, nomor WhatsApp terenkripsi, opsi `is_anonymous`, dan lampiran opsional (`private/complaint-attachments`). Sistem mengembalikan konfirmasi kode tiket `ADU-YYYY-NNNNN` tanpa halaman pelacakan publik.
2. **Penanganan & Publikasi Ringkasan:** `Admin Desa` atau `Editor` menindaklanjuti pengaduan di `/admin/pengaduan/{id}` dengan status, prioritas, tanggapan resmi, catatan internal, dan unggahan bukti tindak lanjut (`private`). Hanya akun dengan izin `complaints.publish` (`Editor` / `Super Admin`) yang dapat menayangkan ringkasan teranonim ke halaman `/pelayanan/pengaduan` tanpa menampilkan nama lengkap pelapor, nomor WhatsApp, email, maupun catatan internal.
