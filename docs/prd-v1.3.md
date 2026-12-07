# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# Website Profil dan Informasi Publik Desa Satria Mekar

**Dokumen:** Product Requirements Document (PRD)  
**Produk:** Website Resmi Pemerintah Desa Satria Mekar  
**Wilayah:** Desa Satria Mekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat  
**Versi:** 1.3 — Penyempurnaan Skema Database, Keamanan Dokumen, Mekanisme Impor, dan Penyelarasan Dokumen UI/UX  
**Status:** Draft Final untuk Validasi Kebutuhan bersama Pemerintah Desa  
**Tanggal Revisi:** 27 November 2026  
**Platform:** Website responsif untuk desktop, tablet, dan smartphone  
**Bahasa Utama:** Bahasa Indonesia  
**Dokumen Terkait:** `UIUX.md`, Wireframe Phase 1, ERD Final, Data Dictionary Final, dan Dokumen Teknis Implementasi

> **Catatan Penggunaan & Status Acuan Tunggal (*Single Source of Truth*):**  
> PRD Versi 1.3 ini merupakan **acuan tunggal resmi** terkait ruang lingkup produk, perilaku sistem, pengelolaan konten, rancangan database, alur impor Excel/CSV, keamanan, kepatuhan privasi, kriteria penerimaan, dan tahapan implementasi Phase 1. PRD bukan dokumen desain visual; detail tampilan, komponen, *design system*, dan prototipe diatur dalam `UIUX.md` yang **wajib diselaraskan 100%** terhadap ruang lingkup PRD ini.

---

## Ringkasan Perubahan (Changelog v1.2 ke v1.3)

| Area Perubahan | Perbaikan pada Versi 1.3 |
|---|---|
| **Penyelarasan Wireframe & `UIUX.md`** | Menambahkan aturan tegas penyelarasan wireframe agar modul di luar Phase 1 (Pelayanan Surat, Pengaduan, Bansos, APBDes Interaktif) tidak tampil pada navigasi Phase 1, serta mewajibkan penambahan halaman khusus `/statistik`. |
| **Kelengkapan Skema Database** | Menambahkan tabel `village_visions`, `village_greetings`, `village_videos`, `import_batch_changes`, serta tabel opsional `contact_messages`. Memperbaiki *foreign key* pada `history_milestones`, `village_missions`, dan `demographic_breakdowns`. |
| **Dukungan Kurasi & Workflow** | Menambahkan flag `is_featured` pada berita, UMKM, potensi, dan dokumen publik, serta kolom `reviewed_by`, `reviewed_at`, dan `rejection_note` untuk alur review yang tuntas. |
| **Mekanisme *Rollback* Impor** | Menambahkan pelacakan `import_batch_id` dan tabel `import_batch_changes` agar izin `imports.rollback` dapat dijalankan secara deterministik dan aman. |
| **Strategi Penyimpanan Dokumen** | Merevisi alur publikasi dokumen: file disimpan permanen di *private storage* dan disajikan melalui *Controller* terotorisasi tanpa memindahkan file fisik antarfolder. |
| **Hardening Teknis & Operasional** | Menambahkan batas *guardrail* impor Excel untuk *shared hosting* (chunking & batas memori), kebijakan *sanitize-on-write* untuk proteksi XSS, struktur *diff* JSON pada `audit_logs`, dan dukungan *multi-role* / *direct publish* opsional agar operasional kantor desa tidak macet. |

---

# 1. Ringkasan Produk

## 1.1 Latar Belakang

Pemerintah Desa Satria Mekar membutuhkan website resmi sebagai pusat informasi publik dan sarana untuk memperkenalkan profil serta potensi desa. Website diharapkan memudahkan masyarakat memperoleh informasi yang sahih mengenai pemerintahan desa, statistik desa, berita dan pengumuman, agenda kegiatan, UMKM, produk lokal, dokumentasi, dokumen publik, serta kontak resmi pemerintah desa.

Informasi desa saat ini tersebar dalam beberapa format, seperti dokumen teks, foto, dan spreadsheet Excel. Agar informasi dapat diperbarui secara mandiri tanpa mengubah *source code*, website dilengkapi **Admin Dashboard** sebagai area internal bagi perangkat desa yang diberi kewenangan. Dashboard digunakan untuk mengelola konten, memperbarui data publik, mengatur akun dan hak akses, serta mengimpor data Excel/CSV yang relevan melalui tahapan validasi terkontrol.

Pengembangan awal difokuskan pada satu ruang lingkup utama, yaitu **Phase 1: Website Publik beserta Admin Dashboard inti** untuk mengelola konten dan data publik. Pekerjaan Phase 1 dibagi menjadi **lima subfase implementasi (1.1–1.5)** yang dikerjakan secara bertahap. Sistem Informasi Desa (SID)—seperti pengajuan surat online, pengelolaan data penduduk individual, pengaduan bertiket, dan administrasi internal—berada **di luar ruang lingkup Phase 1** dan hanya dapat direncanakan melalui pembahasan serta persetujuan tertulis tersendiri bersama Pemerintah Desa.

## 1.2 Visi Produk

Menyediakan portal digital resmi Desa Satria Mekar yang mudah diakses, informatif, terkelola, berwibawa, dan dapat dipercaya, sekaligus menjadi fondasi teknis yang siap dikembangkan secara bertahap sesuai kebutuhan dan persetujuan Pemerintah Desa.

## 1.3 Tujuan Produk

1. Menyediakan satu sumber informasi resmi mengenai Desa Satria Mekar.
2. Memperkenalkan profil, sejarah, wilayah, pemerintahan, visi-misi, dan identitas desa.
3. Menyajikan statistik desa dalam bentuk agregat dengan periode, definisi indikator, dan sumber data yang jelas.
4. Menyebarkan berita, pengumuman resmi, dan agenda kegiatan desa secara tepat waktu.
5. Memperkenalkan UMKM, produk lokal, serta potensi desa kepada warga maupun pengunjung dari luar desa.
6. Menyediakan galeri foto dan video sebagai dokumentasi resmi kegiatan desa.
7. Menyediakan pusat unduhan dokumen publik yang telah melalui klasifikasi dan persetujuan pejabat berwenang.
8. Memudahkan masyarakat menemukan alamat, kontak, jam operasional, lokasi, dan kanal resmi pemerintah desa.
9. Memungkinkan perangkat desa mengelola informasi melalui Admin Dashboard tanpa mengubah *source code*.
10. Menyediakan pengelolaan akun, *role*, dan *permission* untuk membatasi akses admin sesuai tugas dan kewenangannya.
11. Memungkinkan impor Excel/CSV untuk dataset publik yang disepakati melalui validasi, *preview*, persetujuan, pencatatan riwayat, dan kendali *rollback* yang aman.
12. Menjaga agar data pribadi penduduk tidak tercampur dengan data publik dan tidak ditampilkan tanpa dasar hukum yang sah.
13. Menyediakan fondasi teknis yang modular dan terawat tanpa memaksakan pembangunan SID sejak awal.

## 1.4 Indikator Keberhasilan Produk

Keberhasilan Phase 1 dinilai dari indikator berikut:

- Website publik dapat diakses tanpa login pada perangkat desktop, tablet, dan smartphone.
- Seluruh menu utama dan halaman prioritas Phase 1 tersedia, saling terhubung, dan berfungsi sesuai spesifikasi.
- Informasi profil, sambutan, berita, pengumuman, agenda, statistik, UMKM, potensi, galeri, dokumen publik, dan kontak dapat dikelola penuh dari Admin Dashboard.
- Admin dapat membuat, memperbarui, meninjau, menerbitkan, menolak dengan catatan revisi, dan mengarsipkan konten sesuai hak akses.
- Operator Data dapat mengimpor dataset publik yang disepakati melalui tahapan validasi, *mapping*, dan *preview* sebelum *commit*.
- Setiap informasi faktual dan statistik mencantumkan periode, sumber, atau penanggung jawab, serta tidak menampilkan data contoh (*dummy*) di *production*.
- Website tidak menyimpan maupun mempublikasikan data individu sensitif seperti NIK, nomor KK, alamat rumah pribadi, atau daftar penerima bantuan sosial per individu.
- Perangkat desa yang ditunjuk mampu mengoperasikan dashboard secara mandiri setelah pelatihan dan penyerahan dokumentasi.

Target kuantitatif (seperti waktu muat, kapasitas trafik, dan SLA *uptime*) ditetapkan bersama Pemerintah Desa setelah spesifikasi hosting dan metode pengukuran disepakati.

## 1.5 Prinsip Produk

- **Public first:** informasi publik dapat dibaca tanpa akun dan tanpa login.
- **Admin only for management:** hanya perangkat desa yang diautentikasi dan diotorisasi yang dapat mengelola konten dan data.
- **Verified before published:** konten, dokumen, dan dataset penting harus diperiksa sebelum diterbitkan, dengan fleksibilitas *permission* bagi kantor desa berpersonel terbatas.
- **Privacy by design:** Phase 1 hanya memproses data publik dan data statistik agregat, bukan database identitas lengkap penduduk.
- **Source and period clarity:** statistik dan informasi faktual wajib memiliki periode, sumber, serta tanggal pembaruan.
- **Mobile first:** pengalaman baca dan navigasi diprioritaskan nyaman pada layar smartphone.
- **Maintainable:** seluruh konten dinamis dikelola melalui CMS/dashboard, bukan ditanam permanen (*hardcoded*) pada kode program.
- **Incremental delivery:** satu Phase 1 dieksekusi melalui lima subfase (1.1–1.5) dengan *gate* dan kriteria penerimaan terukur pada setiap subfase.
- **No scope assumption:** fitur SID tidak dianggap disetujui hanya karena arsitektur memungkinkan pengembangan di masa depan.

## 1.6 Definisi Istilah

| Istilah | Definisi dalam Proyek |
|---|---|
| **Website Publik** | Bagian website yang dapat diakses masyarakat secara bebas tanpa login. |
| **Admin Dashboard** | Area internal tertutup bagi perangkat desa yang telah diautentikasi dan diberi hak akses (*permission*). |
| **CMS** | *Content Management System*, fitur untuk membuat, mengubah, meninjau, menerbitkan, dan mengarsipkan konten. |
| **Data Agregat** | Data statistik gabungan yang tidak mengidentifikasi individu (contoh: total penduduk per kelompok usia atau per dusun). |
| **Dataset** | Kumpulan data terstruktur untuk tujuan tertentu (contoh: statistik penduduk tahunan atau direktori UMKM). |
| **Import Batch** | Satu sesi proses impor file Excel/CSV yang memiliki identitas unik, status, hasil validasi, rekam jejak perubahan, dan riwayat. |
| **Staging** | Area tabel sementara untuk menampung dan memvalidasi baris hasil pembacaan file sebelum diterapkan ke tabel produksi. |
| **RBAC** | *Role-Based Access Control*, pembatasan akses sistem berdasarkan peran (*role*) dan izin spesifik (*permission*). |
| **Permission** | Izin granular untuk menjalankan aksi tertentu (contoh: `news.publish`, `imports.commit`). |
| **SID** | Sistem Informasi Desa yang mencakup layanan surat, kependudukan individual, pengaduan, atau operasional pemerintahan internal. Di luar Phase 1. |
| **PPID** | Pejabat Pengelola Informasi dan Dokumentasi yang bertanggung jawab atas klasifikasi dan layanan informasi publik sesuai regulasi. |
| **NIK** | Nomor Induk Kependudukan. Data pribadi strategis yang bukan *password* dan bukan kredensial autentikasi website publik. |

---

# 2. Model Produk, Batas Ruang Lingkup, dan Penyelarasan Dokumen

## 2.1 Pembagian Area Produk

Produk Phase 1 terdiri atas dua area terintegrasi: **Website Publik** (untuk masyarakat) dan **Admin Dashboard** (untuk pengelola internal desa). Pengembangan SID dicatat terpisah di luar Phase 1.

### A. Website Publik — Bagian Utama Phase 1

1. Beranda.
2. Profil Desa (Sejarah, Geografis & Demografis, Visi & Misi, Pemerintahan & Perangkat Desa, Wilayah Administratif, Peta Desa).
3. Informasi Desa (Berita Desa, Pengumuman Resmi, Agenda Kegiatan).
4. Statistik Desa (halaman khusus visualisasi data agregat lintas periode).
5. Potensi Desa (UMKM & Produk Lokal, Wisata & Kebudayaan, Pertanian & Peternakan, Produk Unggulan).
6. Galeri (Galeri Foto/Album dan Video Desa).
7. Dokumen Publik (Pusat unduhan dokumen non-sensitif terverifikasi).
8. Kontak Desa (Informasi kantor, jam operasional, kanal resmi, peta lokasi).
9. Pencarian Konten Publik (lintas modul publik apabila masuk prioritas implementasi).

### B. Admin Dashboard — Bagian Utama Phase 1

1. Autentikasi admin (login, logout, proteksi sesi, dan reset password aman).
2. Dashboard ringkasan status konten, data, dan aktivitas impor.
3. Manajemen Profil Desa, Sambutan Kepala Desa, Sejarah/Timeline, Visi-Misi berperiode, Perangkat Desa, Wilayah Administratif, dan Kontak.
4. Manajemen Berita, Kategori Berita, Pengumuman, dan Agenda Kegiatan.
5. Manajemen Statistik Desa Agregat (snapshot periode & rincian dimensi).
6. Manajemen Potensi Desa, Kategori Usaha, Profil UMKM, dan Produk Lokal.
7. Manajemen Galeri Foto (Album & Item), Media Library, dan Video Desa.
8. Manajemen Kategori dan Dokumen Publik (penyimpanan privat, klasifikasi, review, publikasi, arsip).
9. Manajemen Akun, *Role* (mendukung *multi-role*), dan *Permission*.
10. Modul Impor Excel/CSV untuk dataset publik yang disepakati (Template, Upload, Mapping, Validasi, Preview, Commit, Riwayat, Rollback terkendali).
11. Audit Log terstruktur untuk seluruh aktivitas kritis.
12. Manajemen Pengaturan Website (*Site Settings*).

### C. Sistem Informasi Desa (SID) — Di Luar Ruang Lingkup Phase 1

Modul berikut **tidak** termasuk dalam lima subfase Phase 1 dan memerlukan proposal, PRD, analisis privasi, SOP, serta persetujuan terpisah:

- Pengajuan surat atau layanan administrasi secara online.
- Cek status permohonan pelayanan.
- Pengelolaan data penduduk individual (database kependudukan).
- Pengelolaan dan pencarian penerima bantuan sosial per individu.
- Pengaduan masyarakat dengan sistem tiket dan tindak lanjut internal.
- APBDes interaktif, realisasi anggaran, dan pemantauan proyek pembangunan (*before-after*).
- Integrasi API dengan Dukcapil/SIAK atau sistem eksternal pemerintah lainnya.

## 2.2 Matriks Ruang Lingkup Phase 1

| Area / Modul | Masuk Phase 1? | Catatan Ruang Lingkup |
|---|---|---|
| Beranda | **Ya** | Ringkasan profil, sambutan, statistik, berita, pengumuman, agenda, UMKM/potensi, galeri, dokumen pilihan, dan kontak. |
| Profil Desa | **Ya** | Sejarah & timeline, geografis, visi-misi berperiode, pemerintahan & perangkat, wilayah administratif, peta resmi jika tersedia. |
| Statistik Desa (`/statistik`) | **Ya** | Halaman khusus data agregat dengan pemilih periode, grafik, definisi indikator, dan sumber data. |
| Berita Desa | **Ya** | CMS, kategori, berita unggulan, status publikasi, pencarian, filter, pagination, dan detail. |
| Pengumuman | **Ya** | CMS dengan prioritas, lampiran opsional, periode tampil otomatis, dan pengarsipan. |
| Agenda Kegiatan | **Ya** | Daftar/kalender sederhana dengan tanggal, waktu, lokasi, status, dan tautan dokumentasi. |
| UMKM & Produk Lokal | **Ya** | Direktori informasi dan katalog produk; **bukan** *e-commerce*/marketplace. |
| Potensi Desa | **Ya** | Wisata, budaya, pertanian, peternakan, kerajinan, dan produk unggulan sesuai ketersediaan data resmi. |
| Galeri Foto & Video | **Ya** | Album foto (lightbox/navigasi) dan daftar video dari tautan/embed resmi (misal YouTube). |
| Dokumen Publik | **Ya** | Daftar & unduhan dokumen yang telah diklasifikasikan publik dan disetujui. |
| Kontak Desa | **Ya** | Alamat, kontak kedinasan, jam operasional, media sosial resmi, dan peta kantor. Formulir pesan bersifat **opsional**. |
| Admin Dashboard & RBAC | **Ya** | Autentikasi, *multi-role*, *permission* backend, CMS penuh Phase 1, dan Audit Log. |
| Impor Excel/CSV | **Ya** | Hanya untuk dataset publik/agregat yang disetujui melalui *staging* dan *preview*. |
| APBDes & Realisasi Interaktif | **Tidak** | Di luar Phase 1. Dokumen PDF APBDes yang telah disetujui tetap dapat diunggah di modul **Dokumen Publik**. |
| Monitoring Proyek Pembangunan | **Tidak** | Di luar Phase 1; dipertimbangkan pada fase terpisah. |
| Pelayanan Surat Online & Cek Status | **Tidak** | Kandidat proyek SID terpisah. |
| Pengaduan Masyarakat & Tiket | **Tidak** | Kandidat proyek SID terpisah. |
| Database Penduduk Individual & Cek Bansos | **Tidak** | Memerlukan kajian kewenangan, UU PDP, keamanan tinggi, dan SOP terpisah. |

## 2.3 Hal yang Dilarang dan Di Luar Ruang Lingkup Phase 1

Implementasi Phase 1 **tidak boleh** mencakup:

- Registrasi atau login akun warga.
- Login berbasis Nama + NIK, 6 digit awal NIK, nomor KK, atau kombinasi data kependudukan lainnya.
- Tabel database penduduk individual yang menyimpan NIK, nomor KK, tanggal lahir lengkap, alamat rumah pribadi, atau susunan keluarga.
- Pengunggahan berkas KTP/KK oleh masyarakat.
- Penampilan daftar nama/NIK penerima bantuan sosial dalam format web maupun file unduhan Excel/PDF.
- Sistem transaksi belanja (keranjang, pembayaran, ongkir, stok) pada direktori UMKM.
- Pembuatan surat otomatis, tanda tangan elektronik, notifikasi WhatsApp/SMS otomatis, chatbot AI, atau aplikasi mobile *native*.

## 2.4 Penyelarasan Wajib terhadap Wireframe dan `UIUX.md`

Apabila terdapat rancangan wireframe atau dokumen `UIUX.md` terdahulu yang masih memuat fitur pelayanan/transparansi lanjutan, tim desain **wajib melakukan penyesuaian berikut** sebelum Subfase 1.2 dimulai:

1. **Hapus Menu "Pelayanan" dari Navigasi Utama Phase 1:** Hilangkan tombol "Layanan Online", blok "Akses Cepat Pelayanan", form pengajuan surat, cek status, pengaduan, dan cek bansos dari wireframe Beranda maupun halaman terpisah agar tidak memicu ekspektasi keliru saat validasi dengan Pemerintah Desa.
2. **Ganti Menu "Transparansi" menjadi "Dokumen Publik":** Hilangkan komponen APBDes interaktif, proyek *before-after*, dan form permohonan PPID online dari navigasi Phase 1. Fokuskan halaman tersebut pada pencarian, filter kategori/tahun, metadata, dan unduh dokumen publik terverifikasi (tanpa file sensitif seperti daftar penerima BLT individual).
3. **Tambahkan Halaman Khusus "Statistik Desa" (`/statistik`):** Sediakan rancangan tampilan terdedikasi untuk statistik agregat (pemilih periode snapshot, ringkasan angka kunci, grafik usia/pekerjaan/pendidikan, distribusi wilayah, keterangan sumber & tanggal pembaruan).
4. **Kunci Keputusan Formulir Pesan Kontak:** Sebelum Subfase 1.2, konfirmasi ke Pemerintah Desa apakah halaman Kontak hanya menampilkan kanal resmi (direkomendasikan untuk rilis awal) atau menyertakan formulir pesan (`contact_messages`).
5. **Konsistensi Identitas Visual:** Gunakan foto formal/dokumentasi asli untuk perangkat desa dan berita; hindari avatar kartun atau data *dummy* fiktif pada tampilan final.

## 2.5 Batasan Login dan Akses

| Jenis Pengguna | Perlu Login? | Hak Akses |
|---|---:|---|
| Pengunjung umum | Tidak | Membaca seluruh konten publik dan mengunduh dokumen publik yang disetujui. |
| Warga desa | Tidak | Sama dengan pengunjung umum. |
| Pelaku UMKM | Tidak | Tidak memperoleh akun dashboard; pembaruan data diajukan melalui kanal resmi desa. |
| Admin Desa | **Ya** | Mengelola modul konten/data sesuai *permission* yang diberikan. |
| Editor / Pejabat Pemeriksa | **Ya** | Meninjau, menyetujui, menolak (dengan catatan), menerbitkan, dan mengarsipkan konten/data. |
| Operator Data | **Ya** | Mengunggah, memetakan, memvalidasi, melihat *preview*, dan mengajukan *commit* impor dataset publik. |
| Super Admin | **Ya** | Mengelola akun, *role*, *permission*, konfigurasi sistem, audit log, dan seluruh modul. |

Tidak ada pendaftaran mandiri (*self-registration*) untuk admin. Akun hanya dibuat oleh Super Admin sesuai penetapan resmi Pemerintah Desa.

---

# 3. Pengguna dan Pemangku Kepentingan

## 3.1 Persona Pengguna Publik

- **Warga Desa:** Mengakses website dominan dari smartphone untuk membaca berita, pengumuman, agenda, profil perangkat, serta dokumen publik dengan bahasa sederhana dan tanpa login.
- **Pelaku UMKM:** Menginginkan usaha dan produk lokalnya dikenal luas melalui informasi yang rapi (nama, kategori, deskripsi, foto, dusun, kontak bisnis yang disetujui).
- **Pengunjung Luar Desa:** Mencari profil Desa Satria Mekar, potensi lokal, budaya, produk unggulan, dan lokasi kantor desa.
- **Pencari Informasi Resmi (Instansi/Peneliti/Media):** Membutuhkan data statistik agregat yang memiliki periode/sumber jelas, susunan pemerintahan resmi, dan dokumen publik terverifikasi.

## 3.2 Persona Pengguna Internal (Admin Dashboard)

- **Super Admin:** Penanggung jawab teknis/administratif tertinggi sistem. Mengelola akun, *role*, *permission*, konfigurasi website, dan *audit log*. Jumlah akun dibatasi ketat (disarankan 1–2 akun resmi).
- **Admin Desa:** Mengelola profil, sambutan, berita, pengumuman, agenda, potensi, UMKM, galeri, video, dan dokumen sesuai *permission*.
- **Editor / Approver:** Memeriksa akurasi, kepatuhan privasi, dan kelayakan publikasi sebelum konten, statistik, atau dokumen tayang.
- **Operator Data:** Menyiapkan template, mengimpor file Excel/CSV, memvalidasi hasil *staging*, dan memperbaiki galat data sebelum diajukan untuk *commit* dan publikasi.

> **Catatan Operasional Kantor Desa:** Sistem mendukung **multi-role** pada satu akun (`admin_user_roles`). Apabila perangkat desa yang aktif mengelola website hanya 1–2 orang, Super Admin dapat menetapkan kombinasi *role* (misal Admin Desa + Editor) atau memberikan izin publikasi langsung (*direct publish*) secara eksplisit melalui matriks *permission*, sehingga alur kerja tidak terhambat (*bottleneck*).

## 3.3 Matriks Pemangku Kepentingan (*Stakeholders*)

| Stakeholder | Peran dan Tanggung Jawab |
|---|---|
| Kepala Desa | Penanggung jawab kebijakan informasi resmi, pemberi persetujuan akhir ruang lingkup dan penetapan pengelola. |
| Sekretaris Desa | Koordinator administrasi konten, validasi data kelembagaan, dan pengawasan operasional website. |
| Perangkat Desa (Kasi/Kaur/Kadus) | Penyedia informasi aktual, dokumentasi kegiatan, dan data wilayah sesuai bidang tugas. |
| Operator Website & Operator Data | Pelaksana harian CMS dan impor dataset Excel/CSV. |
| Pejabat Pemeriksa / Editor | Pemeriksa akurasi, klasifikasi dokumen, dan kepatuhan privasi sebelum publikasi. |
| Pengelola UMKM / Pokdarwis / Gapoktan | Sumber verifikasi informasi UMKM, potensi, dan bukti persetujuan publikasi kontak usaha. |
| Masyarakat | Pengguna utama informasi publik. |
| Developer / Tim IT | Perancangan teknis, implementasi, pengamanan, pengujian, *deployment*, backup, dan pelatihan. |

---

# 4. Sitemap, Struktur Halaman, dan Rekomendasi URL

## 4.1 Sitemap Website Publik Phase 1

```text
Website Resmi Pemerintah Desa Satria Mekar
|
|-- Beranda (/)
|
|-- Profil Desa (/profil)
|   |-- Sejarah Desa (/profil/sejarah)
|   |-- Geografis dan Demografis (/profil/geografis-demografis)
|   |-- Visi dan Misi (/profil/visi-misi)
|   |-- Pemerintahan dan Perangkat Desa (/profil/pemerintahan)
|   |-- Wilayah Administratif (/profil/wilayah)
|   `-- Peta Desa (/profil/peta) [opsional sesuai ketersediaan peta resmi]
|
|-- Informasi Desa (/informasi)
|   |-- Berita Desa (/informasi/berita)
|   |   `-- Detail Berita (/informasi/berita/{slug})
|   |-- Pengumuman (/informasi/pengumuman)
|   |   `-- Detail Pengumuman (/informasi/pengumuman/{slug})
|   `-- Agenda Kegiatan (/informasi/agenda)
|       `-- Detail Agenda (/informasi/agenda/{slug})
|
|-- Statistik Desa (/statistik)
|   `-- Filter Periode & Dimensi Statistik Agregat
|
|-- Potensi Desa (/potensi)
|   |-- UMKM dan Produk Lokal (/potensi/umkm)
|   |   |-- Detail UMKM (/potensi/umkm/{slug})
|   |   `-- Detail Produk (/potensi/produk/{slug}) [opsional/di dalam detail UMKM]
|   |-- Wisata dan Kebudayaan (/potensi/kategori/{slug})
|   |-- Pertanian dan Peternakan (/potensi/kategori/{slug})
|   `-- Produk Unggulan (/potensi/produk-unggulan)
|
|-- Galeri (/galeri)
|   |-- Galeri Foto / Album (/galeri)
|   |   `-- Detail Album (/galeri/{slug})
|   `-- Video Desa (/galeri/video)
|
|-- Dokumen Publik (/dokumen-publik)
|   |-- Detail Metadata Dokumen (/dokumen-publik/{slug})
|   `-- Endpoint Unduh Terkontrol (/dokumen-publik/{slug}/unduh)
|
|-- Kontak Desa (/kontak)
|
`-- Halaman Utilitas
    |-- Pencarian Publik (/pencarian)
    |-- Kebijakan Privasi (/kebijakan-privasi)
    `-- Peta Situs (/sitemap & /sitemap.xml)
```

> Menu atau submenu yang belum memiliki data resmi dari Pemerintah Desa dapat disembunyikan melalui pengaturan modul (`site_settings`) agar tidak menampilkan halaman kosong permanen pada saat peluncuran.

## 4.2 Halaman yang Tidak Masuk Sitemap Phase 1

Halaman berikut **tidak dibangun** pada Phase 1:

- `/pelayanan`, `/pelayanan/pengajuan-surat`, `/pelayanan/cek-status`, `/pelayanan/pengaduan`, `/pelayanan/bantuan-sosial`.
- `/transparansi/apbdes`, `/transparansi/pembangunan`, `/transparansi/ppid-form`.
- `/warga/login` atau portal akun warga dalam bentuk apa pun.

## 4.3 Daftar Route Inti (Publik & Admin)

| Area | Route yang Disarankan | Akses & Middleware |
|---|---|---|
| Publik — Beranda & Profil | `/`, `/profil/*` | Publik (Read-only, HTTP Cache/ETag bila sesuai) |
| Publik — Informasi | `/informasi/berita`, `/informasi/pengumuman`, `/informasi/agenda` | Publik |
| Publik — Statistik & Potensi | `/statistik`, `/potensi`, `/potensi/umkm`, `/potensi/umkm/{slug}` | Publik |
| Publik — Galeri & Video | `/galeri`, `/galeri/{slug}`, `/galeri/video` | Publik |
| Publik — Dokumen & Unduh | `/dokumen-publik`, `/dokumen-publik/{slug}/unduh` | Publik (Validasi status & visibility pada Controller) |
| Publik — Kontak & Pencarian | `/kontak`, `/pencarian`, `/kebijakan-privasi` | Publik (Rate-limited untuk pencarian & form kontak opsional) |
| Admin — Autentikasi | `/admin/login`, `/admin/logout`, `/admin/forgot-password` | Guest/Auth + Rate Limiting ketat + CSRF |
| Admin — Dashboard & CMS | `/admin`, `/admin/profil/*`, `/admin/berita/*`, `/admin/statistik/*`, `/admin/umkm/*`, `/admin/galeri/*`, `/admin/dokumen/*`, `/admin/impor/*`, `/admin/users/*`, `/admin/audit-logs` | Auth + Active User Check + RBAC Permission Middleware (`can:...`) |

---

# 5. Kebutuhan Fungsional Website Publik

## 5.1 Beranda

### Tujuan
Menyajikan ringkasan menyeluruh identitas, kondisi, kabar terkini, dan potensi Desa Satria Mekar secara bersih dan cepat diakses.

### Komponen Konten
1. **Header & Navigasi Global:** Logo resmi, nama pemerintah desa, menu navigasi utama, dan kotak pencarian publik (bila diaktifkan).
2. **Hero Section:** Foto lanskap/dokumentasi autentik desa, nama resmi desa, deskripsi singkat, dan tombol aksi menuju Profil Desa atau Informasi Desa.
3. **Sambutan Kepala Desa:** Foto resmi, nama, jabatan, periode, ringkasan sambutan, dan tautan baca selengkapnya (diambil dari `village_greetings` berstatus `published`).
4. **Ringkasan Statistik Desa:** Total penduduk, jumlah kepala keluarga, luas wilayah, dan jumlah dusun/RW/RT dari *snapshot* statistik terbaru berstatus `published`, lengkap dengan keterangan periode dan sumber data.
5. **Berita Terbaru:** 1 berita unggulan (`is_featured = true` atau terbaru) dan daftar berita terbaru berstatus `published`.
6. **Pengumuman Aktif:** Pengumuman berstatus `published` yang masih berada dalam rentang `starts_at` s.d. `ends_at`, diurutkan menurut prioritas dan tanggal.
7. **Agenda Kegiatan Terdekat:** Daftar agenda berstatus `upcoming` atau `ongoing`.
8. **Potensi dan UMKM Unggulan:** Sorotan UMKM (`is_featured = true`), produk unggulan, atau potensi desa terpilih.
9. **Galeri Dokumentasi Terbaru:** Cuplikan album foto atau video terbaru berstatus `published`.
10. **Dokumen Publik Pilihan:** Daftar singkat dokumen penting (`is_featured = true`) beserta tombol unduh.
11. **Kontak & Lokasi Ringkas:** Alamat kantor, telepon/email resmi, jam operasional, dan peta lokasi terverifikasi.
12. **Footer:** Identitas resmi desa, tautan cepat, kontak kedinasan, kebijakan privasi, peta situs, dan hak cipta.

### Aturan Sistem Beranda
- Hanya menampilkan konten dengan status `published` dan waktu tayang yang sudah tercapai.
- Jika suatu blok belum memiliki data resmi (misal belum ada snapshot statistik), tampilkan keterangan **"Data belum tersedia"** atau sembunyikan blok opsional secara elegan; **dilarang** menampilkan angka nol (`0`) seolah-olah data valid.
- Data *dummy* atau *seed* pengembangan dilarang tampil di lingkungan *production*.

## 5.2 Profil Desa

### 5.2.1 Sejarah Desa
- Judul, narasi sejarah desa, foto arsip/dokumentasi yang memiliki izin publikasi, catatan sumber referensi (`source_note`), serta *timeline* peristiwa (`history_milestones`) yang terhubung ke entitas sejarah.

### 5.2.2 Geografis dan Demografis
- **Geografis:** Nama kecamatan/kabupaten/provinsi, luas wilayah ($km^2$), ketinggian/topografi (jika tersedia), batas wilayah (Utara, Selatan, Timur, Barat beserta sumber datanya), serta lokasi kantor desa.
- **Demografis Ringkas:** Mengambil angka agregat dari *snapshot* terbaru yang telah dipublikasikan beserta tautan ke halaman lengkap `/statistik`.

### 5.2.3 Visi dan Misi
- Menampilkan **Visi aktif** beserta periode berlaku (misal periode RPJMDes) dan sumber/dokumen penetapan dari tabel `village_visions`.
- Menampilkan daftar **Misi** secara berurutan (`sort_order`) yang terikat pada Visi periode terkait (`village_missions`).
- Visi-misi periode sebelumnya disimpan dengan status `archived` agar riwayat kelembagaan tidak hilang.

### 5.2.4 Pemerintahan Desa dan Perangkat Desa
- Menampilkan bagan/struktur organisasi (`organizational_positions`) dan daftar profil perangkat desa (`village_officials`): foto resmi, nama lengkap, jabatan, unit/bidang, masa jabatan, dan ringkasan tugas (opsional).
- **Larangan Privasi:** Dilarang menampilkan NIK, nomor KK, tanggal lahir lengkap, alamat rumah pribadi, atau nomor HP pribadi perangkat desa tanpa persetujuan tertulis kedinasan.

### 5.2.5 Wilayah Administratif
- Menampilkan daftar pembagian wilayah bertingkat (Dusun, RW, RT) dari `administrative_units`.
- Menampilkan nama kepala wilayah hanya apabila disetujui untuk publikasi.
- Statistik agregat per dusun dapat ditampilkan apabila tersedia pada *snapshot* statistik dan tidak mengidentifikasi individu.

### 5.2.6 Peta Desa
- Menampilkan lokasi kantor desa (koordinat terverifikasi), peta interaktif (OpenStreetMap/Leaflet), tombol petunjuk arah, penanda fasilitas publik terverifikasi, serta tautan unduh peta resmi (PDF) bila tersedia.
- Batas administratif poligon hanya ditampilkan jika berasal dari data spasial resmi (bukan gambar perkiraan).

## 5.3 Informasi Desa

### 5.3.1 Berita Desa
- Fitur publik: Berita unggulan, daftar berita, pencarian kata kunci, filter kategori, filter tahun/periode (opsional), *pagination*, halaman detail berita, tombol bagikan tautan, dan berita terkait.
- Metadata minimal: judul, slug, ringkasan (*excerpt*), isi terformat aman, gambar utama (*thumbnail* + *alt text*), kategori, unit/nama penulis, tanggal publikasi, dan *meta tags* SEO dasar.

### 5.3.2 Pengumuman
- Daftar pengumuman aktif, halaman detail, label prioritas (`penting` / `info`), tanggal mulai dan berakhir, serta tautan unduh lampiran (disajikan melalui mekanisme file terkontrol).
- Pengumuman yang telah melewati `ends_at` otomatis tidak tampil di daftar aktif, namun tetap dapat diakses di arsip pengumuman apabila kebijakan desa mengizinkan.

### 5.3.3 Agenda Kegiatan
- Daftar agenda mendatang (*upcoming*), sedang berlangsung (*ongoing*), selesai (*completed*), atau dibatalkan (*cancelled*).
- Menampilkan judul, deskripsi, tanggal & waktu mulai/selesai, lokasi, penyelenggara (opsional), dan tautan ke berita atau album galeri terkait.
- Implementasi awal berupa daftar agenda dengan filter bulan/status (kalender interaktif penuh bersifat opsional).

## 5.4 Statistik Desa (`/statistik`)

Halaman terdedikasi untuk menyajikan kondisi kependudukan dan sosial-ekonomi desa secara agregat.

### Fitur Publik
- Pemilih periode (*dropdown* tahun/periode berdasarkan `demographic_snapshots` berstatus `published`).
- Kartu ringkasan: total penduduk, jumlah kepala keluarga, laki-laki, perempuan.
- Visualisasi grafik (Chart.js) dan tabel data responsif untuk dimensi yang tersedia: kelompok usia, tingkat pendidikan, jenis pekerjaan, serta distribusi per dusun/wilayah.
- Panel metadata wajib di setiap bagian: **Periode Data**, **Tanggal Pembaruan**, **Sumber Data**, dan **Catatan/Definisi Indikator**.

### Aturan Privasi & Akurasi Statistik
- Hanya menyimpan dan menampilkan data **agregat**.
- Nilai kosong/tidak tersedia tidak boleh otomatis diubah menjadi `0`.
- Total dan jumlah rincian harus konsisten saat divalidasi.
- **Perlindungan Identifikasi (*Small Cell Suppression*):** Kategori rincian dengan jumlah sangat kecil yang berpotensi mengidentifikasi individu tertentu wajib digabung ke kategori "Lainnya" atau tidak dipublikasikan sebelum disetujui Editor.

## 5.5 Potensi Desa, UMKM, dan Produk Lokal

### 5.5.1 Potensi Desa
- Mengelompokkan potensi menurut kategori (`potential_categories`), seperti Wisata & Kebudayaan, Pertanian, Peternakan, Kerajinan, dan lainnya.
- Setiap item menampilkan judul, kategori, deskripsi, lokasi/wilayah, foto utama, koordinat opsional, dan catatan sumber.

### 5.5.2 Direktori UMKM
- Daftar profil usaha warga (`business_profiles`) dengan pencarian nama usaha, filter kategori usaha, filter dusun/wilayah, dan halaman detail.
- Data minimum: nama usaha, kategori, deskripsi, nama pemilik tampilan (`owner_display_name`), dusun/wilayah, foto/logo usaha, dan kontak bisnis/tautan eksternal (WhatsApp/media sosial).
- **Aturan Persetujuan Kontak:** Kontak bisnis (`public_phone`) hanya tampil jika `public_contact_consent = true` dan bukti/catatan persetujuannya telah dicatat oleh admin.
- Phase 1 murni direktori informasi; tidak ada fitur keranjang, transaksi, maupun akun login pelaku UMKM.

### 5.5.3 Produk Lokal & Produk Unggulan
- Menampilkan produk yang terikat pada profil UMKM (`business_products`): nama produk, foto, deskripsi, varian/kemasan, sertifikasi terverifikasi (misal PIRT/Halal), dan label harga opsional (`price_label` berupa teks, disertai tanggal pembaruan).
- Produk dengan `is_featured = true` ditampilkan pada sorotan Produk Unggulan di halaman Potensi dan Beranda.

## 5.6 Galeri Foto dan Video

### 5.6.1 Galeri Foto (Album)
- Menampilkan daftar album (`gallery_albums`) dengan filter kategori dan tahun.
- Halaman detail album menampilkan kisi foto (`gallery_items`), *lightbox* ukuran penuh dengan navigasi keyboard & tombol *next/prev*, *caption*, *alt text*, tanggal kegiatan, lokasi, dan kredit dokumentasi.

### 5.6.2 Video Desa
- Menampilkan daftar video (`village_videos`) yang berasal dari platform eksternal yang disetujui (misal kanal YouTube resmi desa).
- Menampilkan judul, deskripsi singkat, *thumbnail*, durasi, tanggal publikasi, dan pemutar *embed* aman (*privacy-enhanced embed* seperti `youtube-nocookie.com`). Unggah file video mentah berukuran besar ke server lokal tidak termasuk kebutuhan Phase 1.

## 5.7 Dokumen Publik (`/dokumen-publik`)

- Menyediakan daftar dokumen non-sensitif yang telah diklasifikasikan dan disetujui (misal Perdes, Ringkasan APBDes PDF, RKPDes, Laporan Publik, Pengumuman Resmi PDF).
- Fitur publik: pencarian judul/nomor dokumen, filter kategori, filter tahun dokumen, informasi format & ukuran file, serta tombol unduh.
- **Aturan Keamanan Mutlak:** File fisik tetap berada di *private storage*. Pengunduhan dilayani melalui endpoint `/dokumen-publik/{slug}/unduh` yang memverifikasi `status = 'published'` dan `visibility = 'public'` di sisi backend sebelum mengalirkan file ke browser.

## 5.8 Kontak Desa (`/kontak`)

- Menampilkan nama resmi kantor desa, alamat lengkap, nomor telepon kedinasan, email resmi, WhatsApp layanan kedinasan (jika ditetapkan), jam operasional pelayanan, tautan media sosial resmi, dan peta lokasi kantor.
- **Formulir Pesan Umum (Opsional):** Tidak wajib pada rilis awal. Apabila Pemerintah Desa menyetujui pengaktifannya pada Subfase 1.1, formulir hanya mengumpulkan data minimal (nama, kontak balasan, perihal, pesan), wajib menyertakan *checkbox* persetujuan privasi, dilindungi CAPTCHA & *rate limiting*, disimpan pada tabel `contact_messages`, dan hanya dapat dibaca petugas berwenang di dashboard.

## 5.9 Pencarian Konten Publik (`/pencarian`)

- Mencari konten berstatus `published` lintas modul: Berita, Pengumuman, Agenda, UMKM, Potensi Desa, dan Dokumen Publik.
- Tidak boleh mengindeks atau menampilkan konten *draft*, *pending_review*, *rejected*, *archived*, atau file privat.
- Menyediakan *empty state* yang jelas beserta saran navigasi bila kata kunci tidak ditemukan.

---

# 6. Kebutuhan Admin Dashboard Phase 1

## 6.1 Prinsip Akses dan Keamanan Sesi

- Seluruh route `/admin/*` (kecuali halaman login/reset password) wajib melewati autentikasi sesi dan verifikasi `is_active = true`.
- Otorisasi berbasis *permission* wajib dieksekusi pada **backend** (Laravel Policy/Gate/Middleware) untuk setiap aksi *view*, *create*, *update*, *review*, *publish*, *archive*, dan *import*. Menyembunyikan menu di antarmuka tidak pernah dianggap sebagai pengaman.
- Setiap perangkat desa menggunakan akun individual; penggunaan akun bersama dilarang demi akuntabilitas *audit log*.
- Menerapkan *rate limiting* login, batas waktu sesi (*session timeout*), regenerasi ID sesi saat login/logout, dan mekanisme reset password berbasis token berbatas waktu.

## 6.2 Modul Admin Dashboard

1. **Dashboard Ringkasan:** Metrik jumlah berita (draft/menunggu review/terbit), pengumuman aktif, agenda mendatang, profil UMKM aktif, album galeri, dokumen publik, status *batch* impor terakhir, dan ringkasan aktivitas terbaru.
2. **Manajemen Profil & Kelembagaan:** Pengelolaan `village_profile`, `village_greetings` (Sambutan Kades), `village_history` & `history_milestones`, `village_visions` & `village_missions`, `village_boundaries`, `administrative_units`, `organizational_positions`, dan `village_officials`.
3. **Manajemen Informasi Desa:** CRUD Berita (dengan *rich text editor* yang disanitasi), Kategori Berita, Pengumuman (dengan jadwal tampil & lampiran), dan Agenda Kegiatan, lengkap dengan *preview* sebelum tayang.
4. **Manajemen Statistik Agregat:** Pembuatan/pengelolaan *snapshot* per periode, input manual maupun impor rincian dimensi, pencatatan sumber/definisi, review, publikasi, dan pengarsipan tanpa menimpa histori lama.
5. **Manajemen Potensi & UMKM:** CRUD kategori potensi, data potensi, kategori usaha, profil UMKM (termasuk pencatatan persetujuan kontak), produk lokal, serta penandaan *featured*.
6. **Manajemen Galeri, Video & Media Library:** Pengelolaan album foto, unggah dan optimasi gambar, pengurutan foto, pengisian *alt text* wajib untuk aksesibilitas, serta manajemen tautan Video Desa.
7. **Manajemen Dokumen Publik:** Unggah file ke *private storage*, pengisian metadata & klasifikasi `visibility`, pengajuan review, persetujuan publikasi, dan pengarsipan.
8. **Manajemen Impor Excel/CSV:** Antarmuka terpandu (*wizard*) untuk pilih dataset, unduh template, unggah file, *mapping* kolom, validasi, *preview* detail per baris, *commit*, riwayat *batch*, dan *rollback* terkendali.
9. **Manajemen Akun, Role, dan Permission:** CRUD akun admin, penetapan *multi-role*, aktivasi/penonaktifan akun, dan pengelolaan matriks *permission* (khusus Super Admin).
10. **Pengaturan Website & Audit Log:** Pengelolaan konfigurasi situs (`site_settings`), aktivasi/nonaktivasi modul opsional, serta penelusuran riwayat `audit_logs` dengan filter pengguna, modul, aksi, dan rentang tanggal.

## 6.3 Role dan Matriks Permission Phase 1

| Role | Cakupan Kewenangan Utama |
|---|---|
| **Super Admin** | Seluruh modul, manajemen akun, *role*, *permission*, konfigurasi sistem, *audit log*, dan *rollback* impor darurat. |
| **Admin Desa** | Mengelola profil, sambutan, informasi desa, potensi, UMKM, galeri, video, dan dokumen sesuai *permission*. |
| **Editor / Approver** | Memeriksa, menyetujui, menolak (dengan `rejection_note`), menerbitkan, dan mengarsipkan konten, statistik, serta dokumen. |
| **Operator Data** | Mengunduh template, mengunggah file Excel/CSV, memetakan kolom, memvalidasi, melihat *preview*, dan mengajukan *commit* dataset publik. |

### Daftar Permission Granular (Acuan Awal)

- **Profil & Kelembagaan:** `village_profile.manage`, `greetings.manage`, `officials.manage`, `regions.manage`
- **Berita & Informasi:** `news.view`, `news.create`, `news.update`, `news.review`, `news.publish`, `news.archive`, `announcements.manage`, `announcements.publish`, `events.manage`
- **Statistik:** `statistics.view`, `statistics.create`, `statistics.update`, `statistics.review`, `statistics.publish`
- **Potensi & UMKM:** `potential.manage`, `umkm.manage`, `umkm.publish`
- **Galeri & Media:** `gallery.manage`, `videos.manage`, `media.upload`, `media.delete`
- **Dokumen Publik:** `documents.view`, `documents.upload`, `documents.review`, `documents.publish`, `documents.archive`
- **Impor Data:** `imports.view`, `imports.create`, `imports.preview`, `imports.commit`, `imports.rollback`
- **Administrasi Sistem:** `users.manage`, `roles.manage`, `permissions.manage`, `settings.manage`, `audit_logs.view`
- **Kontak (Opsional):** `contact_messages.view`, `contact_messages.manage`

## 6.4 Workflow Status Konten dan Fleksibilitas Operasional

Status standar lintas modul editorial, statistik, dan dokumen:

| Status | Arti dan Perilaku Sistem |
|---|---|
| `draft` | Sedang disusun; hanya terlihat di dashboard oleh pembuat/admin berwenang. |
| `pending_review` | Diajukan untuk pemeriksaan Editor/Approver; tidak tampil di publik. |
| `rejected` | Ditolak/dikembalikan untuk revisi; wajib menyertakan `rejection_note`. |
| `published` | Disetujui dan tayang di website publik (apabila waktu `published_at` telah tercapai). |
| `archived` | Diturunkan dari tampilan aktif publik namun tetap tersimpan sebagai arsip/histori. |

**Fleksibilitas Kantor Desa:** Jika suatu akun memegang *permission* pembuatan sekaligus publikasi (misalnya karena keterbatasan jumlah operator desa dan telah ditetapkan secara resmi oleh Kepala Desa/Sekdes), sistem mengizinkan opsi **"Simpan & Terbitkan"** langsung dengan tetap mencatatnya di `audit_logs`.

## 6.5 Kebijakan Penyimpanan Media dan File

- **Pemisahan Storage:**
  - *Public Media* (gambar berita, foto profil, foto UMKM, galeri yang disetujui) disimpan pada disk publik dengan nama file teracak (*UUID/hash*) dan optimasi ukuran/thumbnail otomatis (WebP/JPEG terkompresi).
  - *Private Storage* (seluruh file `public_documents`, lampiran pengumuman sensitif, dan file mentah hasil unggah Excel/CSV) disimpan di luar *web root* (`storage/app/private`).
- **Validasi File Ketat:** Verifikasi ganda pada ekstensi, *MIME type* aktual (*magic bytes*), dan batas ukuran file. Server web wajib dikonfigurasi agar direktori unggahan tidak dapat mengeksekusi skrip (`.php`, `.sh`, `.exe`, dsb.).
- **Perlindungan Referensi:** File media tidak boleh dihapus secara permanen apabila masih direferensikan oleh konten berstatus `published` atau `archived`.

## 6.6 Audit Log Terstruktur

Setiap aktivitas kritis wajib dicatat pada `audit_logs` dengan informasi: `admin_user_id`, `action`, `entity_type`, `entity_id`, `summary`, `old_values_json`, `new_values_json`, `ip_address`, `user_agent`, dan `created_at`.

**Aturan Redaksi Log:** Field sensitif seperti `password`, `password_hash`, `remember_token`, dan token sesi **wajib disensor/dikecualikan** sebelum penulisan log. Entri `audit_logs` bersifat *append-only* (tidak dapat diubah atau dihapus lewat antarmuka admin).

---

# 7. Kebutuhan Impor Excel/CSV

## 7.1 Tujuan dan Prinsip Impor

Modul impor memudahkan Operator Data memindahkan data publik dari spreadsheet ke database website secara aman dan konsisten.

Prinsip wajib:
1. Data tidak pernah ditulis langsung dari file ke tabel produksi; seluruh baris melewati tabel *staging* (`import_staging_rows`).
2. Sistem memvalidasi struktur file, header, tipe data, konsistensi agregat, duplikasi, dan integritas relasi.
3. Operator wajib meninjau *preview* dampak (tambah/perbarui/lewati/galat) sebelum mengeksekusi *commit*.
4. Baris invalid tidak boleh diabaikan secara diam-diam.
5. Proses *commit* dieksekusi di dalam **transaksi database tunggal** (*atomic transaction*).
6. Hasil *commit* masuk dengan status awal `draft` atau `pending_review` (tidak otomatis `published` kecuali diotorisasi kebijakan review terpisah).
7. Dataset yang mengandung kolom data pribadi terlarang (seperti header `nik`, `no_kk`, `nomor_kk`, `ktp`, `tanggal_lahir`) **ditolak secara otomatis** oleh validator Phase 1.

## 7.2 Format File dan Batasan Sumber Daya (*Shared Hosting Guardrails*)

- **Format Didukung:** `.xlsx` dan `.csv` (UTF-8). Format lama `.xls` dan file bermakro `.xlsm` **ditolak**.
- **Batas Sumber Daya Default (dapat dikonfigurasi di `.env`):**
  - Ukuran file maksimum: **2 MB** (dapat dinaikkan hingga 5 MB pada VPS).
  - Batas maksimum baris per unggahan: **2.000 baris** per *batch* (memadai untuk dataset agregat/UMKM/wilayah tingkat desa sekaligus mencegah *PHP memory exhausted* dan *HTTP timeout*).
  - Pembacaan file wajib menggunakan mode *read-only data* (`setReadDataOnly(true)`) dan pembacaan bertahap (*chunk reading*, misal 200 baris per *chunk*) agar konsumsi RAM tetap rendah.

## 7.3 Dataset yang Diizinkan pada Phase 1

| `dataset_key` | Target Tabel | Contoh Kolom Utama | Catatan Validasi |
|---|---|---|---|
| `demographic_snapshots` | `demographic_snapshots` | `tahun`, `periode`, `total_penduduk`, `laki_laki`, `perempuan`, `jumlah_kk`, `tanggal_data`, `sumber` | Wajib `laki_laki + perempuan <= total_penduduk` (atau sama sesuai definisi); non-negatif. |
| `demographic_breakdowns` | `demographic_breakdowns` | `tahun`, `periode`, `dimensi`, `kategori`, `kode_wilayah_opsional`, `jumlah` | Harus merujuk ke *snapshot* yang ada; tolak data per individu. |
| `administrative_units` | `administrative_units` | `jenis_wilayah`, `kode`, `nama`, `kode_induk`, `nama_kepala_wilayah`, `urutan` | Validasi hierarki Dusun > RW > RT dan kode induk valid. |
| `village_officials` | `village_officials` | `nama`, `kode_jabatan`, `periode_mulai`, `periode_selesai`, `urutan_tampil` | Hanya data publik kedinasan; tanpa NIK/kontak pribadi. |
| `business_profiles` | `business_profiles` | `kode_usaha_opsional`, `nama_usaha`, `kategori`, `deskripsi`, `nama_pemilik`, `kode_dusun`, `kontak_bisnis`, `izin_kontak_publik` | Jika `izin_kontak_publik = false`, kolom `kontak_bisnis` tidak dipublikasikan. |
| `business_products` | `business_products` | `nama_usaha`, `nama_produk`, `deskripsi`, `harga_label`, `unggulan` | Harus merujuk pada UMKM yang valid. |
| `village_potentials` | `village_potentials` | `nama`, `kategori`, `deskripsi`, `lokasi`, `sumber` | Wajib memiliki kategori valid dan catatan sumber. |

## 7.4 Alur Impor Excel/CSV

```mermaid
flowchart TD
    A[Operator Login] --> B[Pilih Dataset Phase 1]
    B --> C[Unduh Template Resmi atau Unggah File]
    C --> D[Validasi Format, Ukuran, MIME & Deteksi Kolom Terlarang]
    D --> E{Lolos Pemeriksaan Awal?}
    E -- Tidak --> F[Tolak File & Tampilkan Pesan Spesifik]
    E -- Ya --> G[Baca Header & Simpan ke Staging via Chunking]
    G --> H[Mapping Kolom & Simpan Preset Opsional]
    H --> I[Validasi Tipe Data, Duplikasi, & Relasi]
    I --> J[Tampilkan Preview: Valid, Invalid, Duplikat, Dampak]
    J --> K{Ada Error Kritis atau Batal?}
    K -- Batal / Perbaiki --> L[Status Cancelled & Unggah Ulang]
    K -- Lanjut Commit --> M[Validasi Permission Commit]
    M --> N[Eksekusi Transaksi DB & Rekam import_batch_changes]
    N --> O[Update Status Committed & Tulis Audit Log]
    O --> P[Masuk Antrean Review Editor]
    P --> Q[Publikasi ke Website Publik]
```

## 7.5 Kebijakan Duplikasi, Update, dan Mekanisme *Rollback*

- **Penanganan Duplikasi:** Pada tahap *preview*, baris yang cocok dengan kunci unik data eksisting ditandai jelas dan operator memilih kebijakan yang diizinkan dataset: **Lewati (*Skip*)** atau **Perbarui (*Update*)**. Khusus `demographic_snapshots`, periode baru tidak boleh menimpa periode lama secara diam-diam.
- **Mekanisme *Rollback* Terkendali (`imports.rollback`):**
  - Setiap baris yang ditambahkan atau diubah saat *commit* dicatat dalam tabel `import_batch_changes` (menyimpan `entity_type`, `entity_id`, `action`, dan `before_snapshot_json`).
  - *Rollback* hanya diizinkan oleh Super Admin / role berwenang apabila: (a) data hasil *batch* belum berstatus `published` (atau telah ditarik kembali ke arsip), dan (b) baris target belum dimodifikasi secara manual oleh transaksi/batch lain sesudahnya (dicek melalui perbandingan *timestamp* `updated_at`).
  - Jika kondisi keamanan *rollback* tidak terpenuhi, sistem menolak *rollback* otomatis dan mengarahkan koreksi melalui pembaruan terkontrol agar integritas data terjaga.

## 7.6 Keamanan File Excel/CSV

- Tolak file berformat makro (`.xlsm`) dan file yang terindikasi mengandung *ZIP bomb* / terlalu banyak *sheet*.
- Matikan evaluasi formula saat membaca file.
- Terapkan *CSV Formula Injection escaping* (menambahkan awalan petik tunggal pada sel yang diawali `=`, `+`, `-`, `@`) apabila sistem mengekspor ulang laporan galat ke CSV/Excel.
- File mentah pada `private storage` dan baris `import_staging_rows` memiliki kebijakan retensi (misal dibersihkan otomatis setelah 30–90 hari untuk *batch* berstatus `cancelled`/`failed`, sementara metadata `import_batches` dan `audit_logs` tetap dipertahankan).

---

# 8. Rancangan Database Phase 1

## 8.1 Prinsip Perancangan

Rancangan database pada bab ini mencakup seluruh kebutuhan **Website Publik dan Admin Dashboard Phase 1**. Tabel untuk SID (penduduk individual, permohonan surat, pengaduan, bansos individual) sengaja tidak dibuat pada skema Phase 1 agar tidak menimbulkan celah kepatuhan data.

## 8.2 Standar Teknis Database

- **DBMS:** MySQL 8.x atau MariaDB 10.6+ (dengan *charset* `utf8mb4` dan *collation* `utf8mb4_unicode_ci`).
- **Nama Database Contoh:** `desa_satria_mekar`.
- **Manajemen Skema:** Wajib menggunakan Laravel Migrations dan Seeders yang *idempotent*.
- **Primary Key:** `BIGINT UNSIGNED AUTO_INCREMENT` untuk relasi internal yang efisien; *route* publik menggunakan `slug` unik agar ID internal tidak terekspos.
- **Timestamp & Arsip:** Seluruh tabel transaksional/konten menggunakan `created_at` dan `updated_at`; tabel konten utama mendukung status `archived` dan/atau `deleted_at` (*soft delete*).
- **Integritas Referensial:** Menggunakan *foreign key constraint* dengan kebijakan `ON DELETE RESTRICT` pada tabel master yang masih direferensikan.

## 8.3 Daftar Tabel Lengkap Phase 1

### A. Akun, Hak Akses, Konfigurasi, dan Audit

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `admin_users` | Akun pengguna internal dashboard | `id`, `name`, `username`, `email`, `password_hash`, `is_active`, `last_login_at`, `created_at`, `updated_at` |
| `roles` | Daftar peran RBAC | `id`, `name`, `guard_name`, `description`, `created_at`, `updated_at` |
| `permissions` | Daftar izin granular | `id`, `code`, `guard_name`, `description`, `created_at`, `updated_at` |
| `admin_user_roles` | Relasi *many-to-many* akun dan role | `admin_user_id`, `role_id` |
| `role_permissions` | Relasi *many-to-many* role dan permission | `role_id`, `permission_id` |
| `site_settings` | Pengaturan global & saklar modul | `id`, `setting_key`, `setting_value`, `value_type`, `is_public`, `updated_by`, `updated_at` |
| `audit_logs` | Jejak audit terstruktur (*append-only*) | `id`, `admin_user_id`, `action`, `entity_type`, `entity_id`, `summary`, `old_values_json`, `new_values_json`, `ip_address`, `user_agent`, `created_at` |

### B. Profil Desa, Sambutan, Visi-Misi, dan Kelembagaan

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `village_profile` | Identitas utama & kontak resmi desa (single-row) | `id`, `village_name`, `official_name`, `subdistrict_name`, `regency_name`, `province_name`, `address`, `postal_code`, `phone`, `email`, `whatsapp`, `operational_hours_json`, `social_links_json`, `latitude`, `longitude`, `area_km2`, `logo_media_id`, `hero_media_id`, `updated_by`, `updated_at` |
| `village_greetings` | Sambutan Kepala Desa (mendukung arsip antarperiode) | `id`, `village_official_id` (nullable), `speaker_name`, `speaker_title`, `term_label`, `headline`, `excerpt`, `body`, `photo_media_id`, `status`, `published_at`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`, `created_at`, `updated_at` |
| `village_history` | Narasi sejarah desa | `id`, `title`, `content`, `cover_media_id`, `source_note`, `status`, `updated_by`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at` |
| `history_milestones` | Timeline peristiwa sejarah | `id`, `village_history_id`, `year_label`, `event_title`, `description`, `media_asset_id`, `sort_order`, `status`, `created_at`, `updated_at` |
| `village_visions` | Rumusan Visi desa per periode RPJMDes | `id`, `vision_text`, `period_start`, `period_end`, `source_note`, `is_current`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at` |
| `village_missions` | Poin-poin Misi terikat pada Visi periode terkait | `id`, `vision_id`, `mission_text`, `sort_order`, `status`, `created_at`, `updated_at` |
| `village_boundaries` | Batas wilayah menurut arah mata angin | `id`, `direction`, `neighbor_name`, `neighbor_subdistrict`, `source_note`, `updated_at` |
| `administrative_units` | Wilayah administratif bertingkat (Dusun/RW/RT) | `id`, `parent_id`, `unit_type`, `unit_code`, `unit_name`, `head_name`, `head_name_public`, `sort_order`, `is_active`, `import_batch_id`, `created_at`, `updated_at` |
| `organizational_positions` | Struktur jabatan pemerintahan desa | `id`, `parent_position_id`, `position_code`, `position_name`, `unit_name`, `sort_order`, `is_active` |
| `village_officials` | Profil perangkat desa yang boleh dipublikasikan | `id`, `position_id`, `name`, `bio`, `photo_media_id`, `term_start`, `term_end`, `display_order`, `is_active`, `status`, `import_batch_id`, `created_at`, `updated_at` |

### C. Statistik Agregat

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `demographic_snapshots` | Ringkasan statistik agregat per periode | `id`, `period_year`, `period_key`, `period_date`, `population_total`, `male_total`, `female_total`, `household_total`, `source_document_id`, `source_note`, `indicator_notes`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`, `published_at`, `import_batch_id`, `created_at`, `updated_at` |
| `demographic_breakdowns` | Rincian agregat menurut dimensi (usia, pendidikan, pekerjaan, dusun) | `id`, `snapshot_id`, `dimension`, `category_name`, `administrative_unit_id` (nullable FK), `population_count`, `sort_order`, `import_batch_id` |

### D. Berita, Pengumuman, dan Agenda

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `news_categories` | Kategori berita | `id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at` |
| `news_posts` | Artikel berita desa | `id`, `category_id`, `author_id`, `title`, `slug`, `excerpt`, `body`, `thumbnail_media_id`, `is_featured`, `status`, `published_at`, `reviewed_by`, `reviewed_at`, `rejection_note`, `meta_title`, `meta_description`, `created_at`, `updated_at`, `deleted_at` |
| `announcements` | Pengumuman resmi berperiode | `id`, `title`, `slug`, `content`, `priority`, `attachment_media_id`, `starts_at`, `ends_at`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`, `created_at`, `updated_at`, `deleted_at` |
| `events` | Agenda kegiatan desa | `id`, `title`, `slug`, `description`, `starts_at`, `ends_at`, `location`, `organizer_name`, `event_status`, `publish_status`, `cover_media_id`, `related_news_id` (nullable), `created_by`, `created_at`, `updated_at`, `deleted_at` |

### E. Potensi Desa dan UMKM

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `potential_categories` | Kategori potensi desa | `id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at` |
| `village_potentials` | Data wisata, budaya, pertanian, peternakan | `id`, `category_id`, `title`, `slug`, `description`, `location`, `administrative_unit_id` (nullable), `latitude`, `longitude`, `cover_media_id`, `source_note`, `is_featured`, `status`, `published_at`, `import_batch_id`, `created_at`, `updated_at`, `deleted_at` |
| `business_categories` | Kategori usaha UMKM | `id`, `name`, `slug`, `is_active`, `created_at`, `updated_at` |
| `business_profiles` | Profil direktori UMKM | `id`, `category_id`, `business_code` (nullable), `business_name`, `slug`, `description`, `owner_display_name`, `administrative_unit_id`, `public_phone`, `public_contact_consent`, `consent_note`, `cover_media_id`, `is_featured`, `is_active`, `status`, `published_at`, `import_batch_id`, `created_at`, `updated_at`, `deleted_at` |
| `business_products` | Katalog produk lokal milik UMKM | `id`, `business_id`, `product_name`, `slug`, `description`, `packaging_info`, `certification_note`, `price_label`, `price_updated_at`, `media_asset_id`, `is_featured`, `status`, `import_batch_id`, `created_at`, `updated_at`, `deleted_at` |

### F. Media, Galeri Foto, Video Desa, dan Dokumen Publik

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `media_assets` | Metadata terpusat seluruh file/gambar | `id`, `original_name`, `stored_name`, `storage_disk`, `storage_path`, `mime_type`, `size_bytes`, `visibility`, `alt_text`, `caption`, `uploaded_by`, `created_at`, `updated_at` |
| `gallery_albums` | Album dokumentasi foto | `id`, `title`, `slug`, `description`, `category`, `event_date`, `location`, `cover_media_id`, `status`, `published_at`, `created_by`, `created_at`, `updated_at`, `deleted_at` |
| `gallery_items` | Daftar foto di dalam album | `id`, `album_id`, `media_asset_id`, `caption`, `alt_text`, `photographer_credit`, `sort_order`, `created_at` |
| `village_videos` | Daftar video desa berbasis embed/tautan eksternal | `id`, `title`, `slug`, `description`, `provider`, `external_url`, `embed_id`, `thumbnail_media_id`, `duration_seconds`, `is_featured`, `status`, `published_at`, `created_by`, `created_at`, `updated_at`, `deleted_at` |
| `document_categories` | Kategori dokumen publik | `id`, `name`, `slug`, `description`, `is_active` |
| `public_documents` | Metadata & klasifikasi dokumen publik | `id`, `category_id`, `media_asset_id`, `title`, `slug`, `document_number`, `description`, `document_year`, `document_date`, `visibility`, `is_featured`, `status`, `published_at`, `download_count`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note`, `created_at`, `updated_at`, `deleted_at` |

### G. Impor Data dan Pelacakan *Rollback*

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `import_templates` | Definisi skema template & preset mapping kolom | `id`, `dataset_key`, `template_version`, `schema_json`, `mapping_preset_json`, `is_active`, `updated_at` |
| `import_batches` | Catatan setiap sesi unggah/impor | `id`, `dataset_key`, `source_filename`, `source_storage_path`, `uploaded_by`, `committed_by`, `status`, `duplicate_policy`, `total_rows`, `valid_rows`, `invalid_rows`, `inserted_rows`, `updated_rows`, `skipped_rows`, `committed_at`, `rolled_back_at`, `created_at`, `updated_at` |
| `import_staging_rows` | Baris sementara hasil parsing & validasi | `id`, `batch_id`, `row_number`, `raw_data_json`, `normalized_data_json`, `validation_errors_json`, `row_action`, `row_status` |
| `import_batch_changes` | Rekam jejak perubahan untuk mendukung *rollback* aman | `id`, `batch_id`, `entity_type`, `entity_id`, `change_type` (`inserted`/`updated`), `before_snapshot_json`, `applied_at` |

### H. Modul Opsional (Hanya Dibuat Jika Formulir Kontak Disetujui pada Subfase 1.1)

| Tabel | Fungsi | Kolom Utama |
|---|---|---|
| `contact_messages` *(Opsional)* | Pesan umum dari halaman Kontak | `id`, `sender_name`, `sender_contact`, `subject`, `message`, `privacy_consent`, `status` (`unread`/`read`/`replied`/`archived`), `handled_by`, `ip_hash`, `created_at`, `updated_at` |

## 8.4 Tabel yang Sengaja Tidak Dibuat pada Phase 1

Tabel berikut **dilarang** dibuat pada migration Phase 1:

- `residents` / `citizens` (data penduduk per individu).
- `resident_documents` (file KTP/KK warga).
- `service_types`, `service_requests`, `service_request_documents`, `service_request_status_histories`.
- `complaints`, `complaint_attachments`, `complaint_status_histories`.
- `social_assistance_programs`, `social_assistance_recipients`.
- `apbdes_budgets`, `development_projects` (kecuali disetujui pada proyek/fase terpisah).

## 8.5 ERD Ringkas Phase 1 (Revisi v1.3)

```mermaid
erDiagram
    ADMIN_USERS ||--o{ ADMIN_USER_ROLES : has
    ROLES ||--o{ ADMIN_USER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    ADMIN_USERS ||--o{ AUDIT_LOGS : generates

    VILLAGE_HISTORY ||--o{ HISTORY_MILESTONES : details
    VILLAGE_VISIONS ||--o{ VILLAGE_MISSIONS : has
    ADMINISTRATIVE_UNITS ||--o{ ADMINISTRATIVE_UNITS : parent_of
    ORGANIZATIONAL_POSITIONS ||--o{ ORGANIZATIONAL_POSITIONS : parent_of
    ORGANIZATIONAL_POSITIONS ||--o{ VILLAGE_OFFICIALS : assigned_to
    VILLAGE_OFFICIALS ||--o{ VILLAGE_GREETINGS : delivers

    DEMOGRAPHIC_SNAPSHOTS ||--o{ DEMOGRAPHIC_BREAKDOWNS : contains
    ADMINISTRATIVE_UNITS ||--o{ DEMOGRAPHIC_BREAKDOWNS : scopes
    PUBLIC_DOCUMENTS ||--o{ DEMOGRAPHIC_SNAPSHOTS : sources

    NEWS_CATEGORIES ||--o{ NEWS_POSTS : categorizes
    ADMIN_USERS ||--o{ NEWS_POSTS : authors
    GALLERY_ALBUMS ||--o{ GALLERY_ITEMS : contains
    MEDIA_ASSETS ||--o{ GALLERY_ITEMS : references
    MEDIA_ASSETS ||--o{ VILLAGE_VIDEOS : thumbnails

    BUSINESS_CATEGORIES ||--o{ BUSINESS_PROFILES : categorizes
    BUSINESS_PROFILES ||--o{ BUSINESS_PRODUCTS : offers
    ADMINISTRATIVE_UNITS ||--o{ BUSINESS_PROFILES : located_in
    POTENTIAL_CATEGORIES ||--o{ VILLAGE_POTENTIALS : categorizes

    DOCUMENT_CATEGORIES ||--o{ PUBLIC_DOCUMENTS : categorizes
    MEDIA_ASSETS ||--o{ PUBLIC_DOCUMENTS : stores

    ADMIN_USERS ||--o{ IMPORT_BATCHES : uploads
    IMPORT_BATCHES ||--o{ IMPORT_STAGING_ROWS : stages
    IMPORT_BATCHES ||--o{ IMPORT_BATCH_CHANGES : tracks
```

## 8.6 Constraint dan Index Minimum

### Unique Constraints
- `admin_users(username)` dan `admin_users(email)` (jika email wajib).
- `roles(name)`, `permissions(code)`, `site_settings(setting_key)`.
- `news_posts(slug)`, `announcements(slug)`, `events(slug)`, `village_potentials(slug)`, `business_profiles(slug)`, `business_products(slug)`, `gallery_albums(slug)`, `village_videos(slug)`, `public_documents(slug)`.
- `news_categories(slug)`, `business_categories(slug)`, `potential_categories(slug)`, `document_categories(slug)`.
- `admin_user_roles(admin_user_id, role_id)`, `role_permissions(role_id, permission_id)`.
- `demographic_snapshots(period_year, period_key)`.
- `demographic_breakdowns(snapshot_id, dimension, category_name)`.
- `import_staging_rows(batch_id, row_number)`.

### Composite & Query Indexes
- `news_posts(status, published_at, is_featured)`
- `announcements(status, starts_at, ends_at, priority)`
- `events(publish_status, event_status, starts_at)`
- `business_profiles(status, is_active, category_id, administrative_unit_id, is_featured)`
- `public_documents(visibility, status, document_year, category_id, is_featured)`
- `import_batches(dataset_key, status, created_at)`
- `import_batch_changes(batch_id, entity_type, entity_id)`
- `audit_logs(entity_type, entity_id, created_at)` dan `audit_logs(admin_user_id, created_at)`

## 8.7 Data Dictionary — Tipe Data Rekomendasi

| Tabel | Kolom | Tipe Data | Keterangan |
|---|---|---|---|
| `admin_users` | `id` | `BIGINT UNSIGNED` | Primary Key. |
| `admin_users` | `name`, `username`, `email` | `VARCHAR(150)`, `VARCHAR(80)`, `VARCHAR(190)` | `username` UNIQUE NOT NULL. |
| `admin_users` | `password_hash` | `VARCHAR(255)` | Argon2id / Bcrypt hash. |
| `village_profile` | `operational_hours_json`, `social_links_json` | `JSON` | Struktur jam buka & daftar tautan medsos resmi. |
| `village_profile` | `area_km2`, `latitude`, `longitude` | `DECIMAL(12,4)`, `DECIMAL(10,7)` | Nullable jika belum diverifikasi. |
| `village_greetings` | `body` | `LONGTEXT` | Konten sambutan disanitasi saat simpan. |
| `village_visions` | `period_start`, `period_end` | `SMALLINT UNSIGNED` | Tahun mulai & berakhir periode visi. |
| `administrative_units` | `unit_type`, `unit_code`, `unit_name` | `VARCHAR(20)`, `VARCHAR(30)`, `VARCHAR(120)` | `unit_type`: `DUSUN`, `RW`, `RT`. |
| `demographic_snapshots` | `period_year`, `period_key` | `SMALLINT UNSIGNED`, `VARCHAR(30)` | Contoh: `2026`, `semester_1`. |
| `demographic_snapshots` | total agregat | `BIGINT UNSIGNED` | Non-negatif, nullable jika belum ada angka. |
| `demographic_breakdowns` | `dimension`, `category_name`, `population_count` | `VARCHAR(40)`, `VARCHAR(120)`, `BIGINT UNSIGNED` | Dimensi: `age_group`, `education`, `occupation`, `region`. |
| `news_posts` | `title`, `slug`, `excerpt`, `body` | `VARCHAR(200)`, `VARCHAR(220)`, `VARCHAR(500)`, `LONGTEXT` | `body` disanitasi *whitelist* HTML saat disimpan. |
| `news_posts` / konten lain | `status`, `rejection_note` | `VARCHAR(20)`, `TEXT` | Status workflow + alasan penolakan jika `rejected`. |
| `village_videos` | `provider`, `external_url`, `embed_id`, `duration_seconds` | `VARCHAR(30)`, `VARCHAR(500)`, `VARCHAR(100)`, `INT UNSIGNED` | Hanya menerima domain provider yang masuk *whitelist* (misal YouTube). |
| `media_assets` | `storage_disk`, `storage_path`, `mime_type`, `size_bytes`, `visibility` | `VARCHAR(30)`, `VARCHAR(255)`, `VARCHAR(120)`, `BIGINT UNSIGNED`, `VARCHAR(20)` | `storage_disk`: `public` atau `private`. |
| `public_documents` | `document_year`, `visibility`, `download_count` | `SMALLINT UNSIGNED`, `VARCHAR(20)`, `BIGINT UNSIGNED` | File selalu berada di disk `private`. |
| `import_batches` | `status`, `duplicate_policy` | `VARCHAR(30)`, `VARCHAR(20)` | `status`: `uploaded`, `validating`, `preview`, `committed`, `rolled_back`, `failed`, `cancelled`. |
| `import_batch_changes` | `change_type`, `before_snapshot_json` | `VARCHAR(20)`, `JSON` | Menyimpan keadaan sebelum *update* untuk *rollback*. |
| `audit_logs` | `old_values_json`, `new_values_json` | `JSON` | Nullable; data sensitif wajib disensor sebelum ditulis. |

---

# 9. Ketentuan Identitas dan Privasi pada Phase 1

1. **Tanpa Login Warga:** Seluruh website publik dapat diakses tanpa registrasi maupun autentikasi.
2. **Larangan Penggunaan NIK sebagai Kredensial:** NIK bukan *password*, bukan PIN, dan tidak boleh dipakai bersama Nama untuk login atau pencarian data publik.
3. **Nol Penyimpanan Data Pribadi Penduduk:** Skema database dan modul impor Phase 1 menolak penyimpanan NIK, nomor KK, tanggal lahir lengkap individu, alamat rumah pribadi, dan daftar penerima bantuan sosial.
4. **Mitigasi Re-Identifikasi pada Statistik Agregat:** Rincian statistik dengan jumlah terlalu kecil yang memungkinkan identifikasi seseorang di tingkat RT/dusun wajib diagregasikan ulang sebelum dipublikasikan.
5. **Persetujuan Publikasi Kontak & Media:** Kontak bisnis UMKM, foto resmi perangkat desa, serta foto dokumentasi warga harus memiliki persetujuan publikasi sesuai kebijakan pemerintah desa.

---

# 10. Alur Bisnis Phase 1

## 10.1 Alur Pembuatan, Review, dan Publikasi Konten

```mermaid
flowchart TD
    A[Admin / Penulis Login] --> B[Buat atau Edit Konten]
    B --> C[Sanitasi Input & Simpan sebagai Draft]
    C --> D{Punya Permission Publish Langsung?}
    D -- Ya & Dipilih --> H[Publikasikan & Catat Audit Log]
    D -- Tidak / Perlu Review --> E[Ajukan Review: pending_review]
    E --> F{Pemeriksaan Editor / Approver}
    F -- Perlu Revisi --> G[Set Status rejected + Isi rejection_note]
    G --> B
    F -- Disetujui --> H
    H --> I[Tampil di Website Publik Sesuai Jadwal]
```

## 10.2 Alur Pembaruan Statistik Agregat

1. Operator Data menyiapkan dataset agregat resmi lengkap dengan tahun, periode, tanggal data, definisi indikator, dan sumber.
2. Operator menginput manual atau mengunggah file Excel/CSV melalui modul Impor.
3. Sistem memvalidasi tipe data, nilai non-negatif, kesesuaian jumlah rincian, serta memastikan tidak ada kolom identitas individu.
4. Operator memeriksa *preview* dan melakukan *commit* ke tabel `demographic_snapshots` / `demographic_breakdowns` (status awal `pending_review`).
5. Editor/pejabat pemeriksa memverifikasi angka, sumber, dan risiko *small cell identification*.
6. Setelah disetujui, status berubah menjadi `published` dan tampil pada `/statistik` serta Beranda tanpa menimpa histori periode sebelumnya.

## 10.3 Alur Publikasi Data UMKM

1. Admin menerima data usaha dan bukti/konfirmasi persetujuan publikasi kontak dari pemilik usaha atau pendata resmi desa.
2. Admin menginput atau mengimpor profil UMKM dan produknya ke dashboard.
3. Admin menandai `public_contact_consent` sesuai status persetujuan yang sah.
4. Setelah lolos review/publikasi, UMKM tampil pada direktori `/potensi/umkm`.
5. Permintaan perubahan atau penghapusan profil UMKM disampaikan melalui kanal kontak resmi desa.

## 10.4 Alur Publikasi dan Unduh Dokumen Publik (Revisi Arsitektur Keamanan)

1. Admin mengunggah file dokumen (PDF/dokumen resmi) ke **`private storage`** (`storage/app/private/documents/...`) dengan nama file teracak dan status awal `draft`.
2. Admin melengkapi metadata (judul, kategori, nomor dokumen, tahun, deskripsi) dan mengajukan pemeriksaan (`pending_review`).
3. Petugas/pejabat berwenang memeriksa isi dokumen guna memastikan tidak ada data pribadi (NIK, alamat rumah, tanda tangan basah sensitif, daftar penerima bansos) atau informasi yang dikecualikan.
4. Jika disetujui, petugas mengubah `visibility = 'public'` dan `status = 'published'`. **File fisik tidak dipindahkan ke folder publik.**
5. Ketika pengunjung mengakses `/dokumen-publik/{slug}/unduh`, *Controller* backend memverifikasi status dan visibilitas di database secara *real-time*, menambah `download_count`, lalu mengalirkan file dengan *header* aman (`Content-Disposition: attachment` atau `inline` untuk PDF, serta `X-Content-Type-Options: nosniff`).
6. Jika dokumen diarsipkan atau diturunkan (`archived`), akses unduhan langsung terputus seketika tanpa meninggalkan file yatim (*orphan file*) di folder publik.

---

# 11. Kebutuhan Nonfungsional

## 11.1 Performance

- Halaman publik dioptimalkan untuk koneksi seluler (kompresi gambar otomatis, *lazy loading* gambar/video embed, aset CSS/JS terbundel & terminifikasi).
- Menggunakan *caching* server (halaman/query publik yang jarang berubah seperti Profil Desa dan Pengaturan Situs) dengan invalidasi otomatis saat admin menyimpan perubahan.
- *Pagination* wajib untuk Berita, Pengumuman, Agenda, UMKM, Galeri, Dokumen Publik, dan tabel Admin Dashboard.
- Pembatasan permintaan (*rate limiting*) pada login, pencarian publik, unduh berulang, unggah media, impor data, dan form kontak opsional.

## 11.2 Responsive Design

- Pengujian wajib pada *viewport*: Desktop `1440px`, Laptop `1280px`, Tablet `768px`, Mobile `390px`, dan Mobile kecil `375px`.
- Bebas dari *horizontal overflow*. Tabel data (wilayah, statistik, dokumen) wajib menggunakan pembungkus gulir horizontal terkontrol atau adaptasi kartu pada layar kecil.

## 11.3 Accessibility

- Mengacu pada **WCAG 2.1 Level AA**.
- Kontras teks dan elemen interaktif memenuhi rasio minimum.
- Navigasi penuh dapat dioperasikan melalui keyboard dengan indikator *focus state* yang jelas.
- Seluruh input form memiliki `<label>` eksplisit, indikator kolom wajib, dan pesan kesalahan yang menjelaskan cara perbaikan.
- Gambar informatif wajib memiliki `alt_text`. Status konten tidak hanya dibedakan lewat warna, tetapi juga teks/ikon.

## 11.4 Security

- **HTTPS Wajib** di *production* (disertai HSTS dan cookie sesi `Secure`, `HttpOnly`, `SameSite=Lax`).
- **Hashing Password:** Argon2id atau Bcrypt melalui mekanisme standar framework.
- **Proteksi XSS (*Sanitize-on-Write*):** Konten *rich text* (`news_posts.body`, `village_greetings.body`, `village_history.content`, dll.) wajib disanitasi menggunakan *whitelist sanitizer* (seperti HTMLPurifier) **pada saat disimpan ke database**, bukan hanya saat dirender, dilengkapi *escaping* bawaan Blade (`{{ }}`).
- **Proteksi Injeksi & CSRF:** Query sepenuhnya menggunakan ORM/Prepared Statements; proteksi CSRF aktif pada seluruh form *state-changing*.
- **Security Headers:** Menerapkan `X-Frame-Options`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, dan `Content-Security-Policy` (disesuaikan untuk embed peta & YouTube resmi).
- **Manajemen Rahasia:** Seluruh kredensial database, *app key*, dan konfigurasi sensitif disimpan di `.env` dan tidak pernah masuk ke Git.

## 11.5 Privacy

- Minimisasi pengumpulan data pada sisi publik.
- Tidak mencantumkan data pribadi ke dalam *application log*, *audit log*, maupun layanan analitik pihak ketiga.
- Halaman `/kebijakan-privasi` wajib tersedia sebelum peluncuran.

## 11.6 Availability, Backup, dan Pemulihan

- Backup otomatis database terjadwal minimal harian dan backup file media/dokumen minimal mingguan.
- Salinan backup disimpan di lokasi terpisah (*off-site storage*) dari server aplikasi utama.
- Uji pemulihan (*restore drill*) wajib dilakukan minimal satu kali sebelum *go-live* dan terdokumentasi beserta penanggung jawabnya.

## 11.7 Maintainability

- Struktur kode modular (pemisahan *Controller*, *Form Request*, *Service*, *Policy*, dan *Model*).
- Pemisahan ketat lingkungan `development`, `staging`, dan `production`.
- Seluruh perubahan skema dikelola via *migration* di Git; dilarang mengubah struktur tabel *production* secara manual.

## 11.8 SEO dan Discoverability

- URL bersih berbasis `slug`, *meta title*, *meta description*, *Open Graph tags*, `sitemap.xml` dinamis, dan `robots.txt`.
- Halaman `/admin/*`, halaman *preview*, dan lingkungan `staging` wajib menggunakan `noindex, nofollow`.

---

# 12. Validasi, Empty State, dan Error Handling

| Kondisi | Perilaku Sistem yang Diharapkan |
|---|---|
| Data profil/statistik belum tersedia | Tampilkan *empty state* sopan ("Informasi belum tersedia"); dilarang mengarang nilai atau menampilkan angka nol palsu. |
| Statistik/konten belum berstatus `published` | Tidak muncul di daftar publik; akses langsung URL mengembalikan HTTP `404`. |
| Pengumuman melewati `ends_at` | Otomatis tidak tampil di blok pengumuman aktif. |
| Akses publik ke dokumen `private` atau `draft` | Kembalikan HTTP `403` atau `404` tanpa membocorkan path file fisik. |
| Pencarian tanpa hasil | Tampilkan pesan tidak ditemukan beserta saran memperluas kata kunci. |
| Upload file terlalu besar / MIME tidak cocok | Tolak pada backend dengan pesan spesifik batas ukuran dan format yang diizinkan. |
| File Excel mengandung kolom terlarang (misal `nik`/`no_kk`) | Tolak seluruh *batch* pada tahap validasi awal dengan peringatan kebijakan privasi Phase 1. |
| Gagal simpan/transaksi database | Lakukan *rollback* transaksi, catat error internal, tampilkan pesan ramah tanpa *stack trace* ke pengguna. |
| Aksi tanpa *permission* | Kembalikan HTTP `403 Forbidden` dan catat upaya akses pada log keamanan. |
| Akun admin nonaktif mencoba login | Tolak autentikasi dengan pesan generik yang aman. |

---

# 13. Kebutuhan Konten dan Sumber Data

## 13.1 Inventaris Data yang Diminta dari Pemerintah Desa

| No. | Data / Dokumen | Penggunaan | Syarat Validasi |
|---:|---|---|---|
| 1 | Logo/lambang resmi desa | Identitas header & footer | Resolusi tinggi (SVG/PNG) dan persetujuan penggunaan resmi. |
| 2 | Nama resmi, alamat kantor, jam operasional | Profil & Kontak | Verifikasi ejaan administratif resmi. |
| 3 | Foto lanskap desa & kantor desa | Hero Section & Profil | Foto asli berizin publikasi. |
| 4 | Teks & foto resmi Sambutan Kepala Desa | Beranda | Persetujuan teks dan foto resmi. |
| 5 | Narasi sejarah & *timeline* desa | Profil Desa | Sumber referensi jelas. |
| 6 | Visi dan Misi berlaku beserta periode | Profil Desa | Mengacu dokumen RPJMDes resmi. |
| 7 | Struktur organisasi & foto perangkat desa | Pemerintahan Desa | Nama, jabatan, periode, dan izin tampil foto. |
| 8 | Daftar Dusun, RW, RT & batas wilayah | Wilayah Administratif | Struktur resmi desa; tanpa perkiraan. |
| 9 | Koordinat kantor desa & peta resmi (bila ada) | Peta & Kontak | Diverifikasi bersama perangkat desa. |
| 10 | Dataset statistik penduduk agregat per periode | Statistik & Beranda | **Tanpa data individu**; wajib ada periode & sumber. |
| 11 | Berita awal, pengumuman, & agenda kegiatan | Informasi Desa | Kelayakan informasi dan tanggal. |
| 12 | Data UMKM, produk lokal, & potensi desa | Potensi Desa | Verifikasi usaha dan persetujuan publikasi kontak. |
| 13 | Album foto dokumentasi & tautan video resmi | Galeri | Kelayakan privasi foto dan tautan kanal resmi. |
| 14 | Dokumen publik (PDF) | Dokumen Publik | Lulus klasifikasi PPID/pejabat berwenang (bebas data pribadi). |
| 15 | File Excel eksisting milik desa | Modul Impor | Audit struktur sheet/header dan pastikan bebas data sensitif. |
| 16 | Daftar calon admin & pembagian kewenangan | Admin Dashboard | Surat/penetapan resmi daftar pengelola. |

## 13.2 Aturan Kualitas Data

- Setiap dataset faktual wajib mencantumkan sumber, periode, dan penanggung jawab.
- Data yang belum dikonfirmasi diberi status belum tersedia, bukan diisi asumsi.
- Perubahan data historis (seperti statistik atau visi-misi) menggunakan mekanisme periode/arsip agar histori tetap utuh.

---

# 14. Analitik dan Pelaporan Internal Phase 1

Dashboard internal menyediakan ringkasan operasional tanpa melanggar privasi:
- Rekap jumlah konten per status (`draft`, `pending_review`, `published`, `archived`) untuk berita, pengumuman, agenda, UMKM, galeri, dan dokumen.
- Rekap jumlah unduhan per dokumen publik (`download_count`).
- Status dan riwayat *batch* impor Excel/CSV.
- Daftar aktivitas kritis terbaru dari `audit_logs`.

Integrasi analitik lalu lintas pengunjung (misal analitik ramah privasi tanpa pelacakan lintas situs) bersifat opsional dan hanya dipasang setelah disetujui bersama kebijakan privasi desa.

---

# 15. Roadmap Implementasi Phase 1 — Website Publik

## 15.1 Struktur Lima Subfase

Seluruh pekerjaan di bawah ini merupakan **satu kesatuan Phase 1** (Website Publik + Admin Dashboard inti). Durasi kalender ditetapkan setelah kapasitas tim, kesiapan data desa, dan spesifikasi hosting dikonfirmasi.

| Subfase | Nama | Fokus Utama | Output Kunci |
|---|---|---|---|
| **1.1** | Analisis, Inventarisasi Data, Penyelarasan Desain, & Fondasi Proyek | Validasi PRD v1.3, audit file Excel, penyelarasan `UIUX.md`/wireframe, finalisasi ERD, dan *setup* proyek | Acuan produk, desain, skema database, dan *environment* siap pakai. |
| **1.2** | Fondasi Website, Admin Dashboard, Profil Desa, & Kontak | Layout global responsif, autentikasi & RBAC backend, CMS profil/sambutan/visi-misi/perangkat/wilayah, dan halaman Kontak | Website dasar dan dashboard inti aktif serta dapat mengelola profil desa. |
| **1.3** | Informasi Desa: Berita, Pengumuman, & Agenda | Halaman publik dan CMS Berita, Pengumuman, Agenda lengkap dengan *workflow* review dan integrasi Beranda | Kanal informasi rutin desa berfungsi penuh dengan kontrol publikasi. |
| **1.4** | Statistik Desa, Potensi, UMKM, Produk Lokal, & Impor Data | Halaman `/statistik`, direktori potensi/UMKM/produk, dan modul impor Excel/CSV (*staging*, *preview*, *commit*, *rollback*) | Data agregat dan potensi ekonomi desa terkelola dengan validasi ketat. |
| **1.5** | Galeri, Video, Dokumen Publik, Integrasi, QA, & Peluncuran | Galeri foto/video, pusat dokumen berbasis *private storage*, pencarian publik, pengujian keamanan/UAT, *deployment*, backup, dan pelatihan | Seluruh portal Phase 1 terintegrasi, aman, dan aktif di *production*. |

## 15.2 Detail Subfase 1.1 — Analisis, Inventarisasi Data, Desain, & Fondasi Proyek

- **Aktivitas:** Validasi PRD v1.3 bersama Pemerintah Desa; inventarisasi data & audit sensitivitas file Excel; penyelarasan `UIUX.md` dan wireframe (menghapus menu SID/Pelayanan/APBDes interaktif dan menambah wireframe `/statistik`); penetapan keputusan formulir kontak opsional; finalisasi ERD & Data Dictionary; *setup* repository Git, Laravel project, Tailwind CSS, dan *environment* `development`/`staging`.
- **Kriteria Selesai (*Gate 1.1 → 1.2*):** PRD & sitemap final disetujui; `UIUX.md` 100% sinkron dengan Phase 1; daftar dataset impor terklasifikasi; skema database bebas tabel SID; *environment* pengembangan siap dijalankan.

## 15.3 Detail Subfase 1.2 — Fondasi Website, Admin Dashboard, Profil Desa, & Kontak

- **Aktivitas:** Implementasi layout global (header, navigasi responsif, breadcrumb, footer) sesuai *design system*; *migration* tabel inti (RBAC, audit log, profil, sambutan, sejarah, visi-misi, perangkat, wilayah, media dasar); implementasi login admin, *multi-role*, *permission* backend, dan *audit log* JSON; CMS pengelolaan profil & kontak; halaman publik Beranda awal, seluruh subhalaman Profil Desa, dan Kontak.
- **Kriteria Selesai (*Gate 1.2 → 1.3*):** Publik akses tanpa login; otorisasi backend teruji (HTTP 403 untuk akses ilegal); seluruh data profil & kontak dinamis dari dashboard; layout lolos uji responsif `375px`–`1440px`.

## 15.4 Detail Subfase 1.3 — Informasi Desa: Berita, Pengumuman, & Agenda

- **Aktivitas:** *Migration* & CMS Berita (dengan *sanitize-on-write* HTMLPurifier), Kategori, Pengumuman berjadwal, dan Agenda Kegiatan; implementasi *workflow* `draft`/`pending_review`/`rejected` (dengan catatan)/`published`/`archived` serta opsi *direct publish* berbasis *permission*; halaman publik indeks, filter, pagination, dan detail; integrasi ringkasan ke Beranda.
- **Kriteria Selesai (*Gate 1.3 → 1.4*):** Konten non-publik dan pengumuman kedaluwarsa tidak tampil di publik; *preview* dan *workflow* review bekerja sesuai *role*; URL `slug` dan *meta* SEO dasar berfungsi.

## 15.5 Detail Subfase 1.4 — Statistik Desa, Potensi, UMKM, Produk Lokal, & Impor Data

- **Aktivitas:** *Migration* & CMS `demographic_snapshots`, `demographic_breakdowns`, potensi, UMKM (dengan verifikasi persetujuan kontak), dan produk lokal; halaman publik `/statistik` (pemilih periode + Chart.js + tabel responsif) serta `/potensi` & `/potensi/umkm`; pembangunan modul Impor Excel/CSV (template resmi, validator kolom terlarang, *chunk reading*, *staging*, *mapping*, *preview*, transaksi *commit*, `import_batch_changes`, dan *rollback* terkendali); integrasi ringkasan statistik & UMKM unggulan ke Beranda.
- **Kriteria Selesai (*Gate 1.4 → 1.5*):** Statistik tersaji sebagai agregat lengkap dengan periode & sumber; histori lama tidak tertimpa; kontak UMKM patuh pada flag persetujuan; impor file valid, invalid, duplikat, dan file berisi kolom NIK teruji dengan hasil akurat.

## 15.6 Detail Subfase 1.5 — Galeri, Video, Dokumen Publik, Integrasi, QA, & Peluncuran

- **Aktivitas:** *Migration* & CMS `gallery_albums`, `gallery_items`, `village_videos`, dan `public_documents`; implementasi penyimpanan permanen dokumen pada *private storage* dengan *Controller* unduh tervalidasi; halaman publik Galeri (*lightbox*), Video Desa, Dokumen Publik, dan Pencarian Lintas Modul; integrasi penuh Beranda; pengujian menyeluruh (fungsional, RBAC backend, keamanan dasar, aksesibilitas WCAG 2.1 AA, responsif, performa, SEO/`sitemap.xml`/`robots.txt`); UAT bersama perangkat desa; *deployment production* (domain + HTTPS), konfigurasi backup otomatis + uji *restore*, pelatihan admin, dan penyerahan dokumentasi.
- **Kriteria Selesai (*Penyelesaian Phase 1*):** Seluruh *Acceptance Criteria* pada Bab 16 terpenuhi, tidak ada temuan kritis UAT/keamanan tersisa, backup & *restore* teruji, dan perangkat desa siap mengoperasikan sistem.

---

# 16. Acceptance Criteria Phase 1

## 16.1 Website Publik
- Seluruh halaman publik Phase 1 dapat diakses tanpa login pada desktop, tablet, dan smartphone tanpa *horizontal overflow*.
- Navigasi konsisten dengan sitemap Phase 1 (tanpa tautan rusak atau menu SID/placeholder).
- Konten yang tampil hanya yang berstatus `published` dan sesuai periode aktif.
- Halaman `/statistik` menampilkan data agregat lengkap dengan periode, sumber, dan pemilih histori periode.
- Dokumen publik dapat diunduh melalui endpoint terkontrol; dokumen privat/draft tidak dapat diakses publik meski URL ditebak.
- Informasi yang belum tersedia menampilkan *empty state* yang jelas, bukan data karangan atau angka nol palsu.

## 16.2 Admin Dashboard & Keamanan
- Akses `/admin/*` tanpa sesi valid diarahkan ke login; akun nonaktif ditolak login.
- Seluruh aksi pengelolaan diverifikasi oleh *permission* backend.
- Workflow `draft → pending_review → published/rejected/archived` berjalan lengkap dengan catatan penolakan dan dukungan *multi-role*.
- Konten *rich text* lolos uji sanitasi XSS pada penyimpanan (*sanitize-on-write*).
- Aktivitas kritis tercatat pada `audit_logs` dengan *diff* nilai aman (tanpa membocorkan password/token).

## 16.3 Impor Excel/CSV & Privasi
- Operator dapat mengunduh template resmi, mengunggah `.xlsx`/`.csv`, memetakan kolom, dan melihat *preview* baris valid/invalid/duplikat.
- File bermakro, format tidak didukung, atau file yang membawa kolom data pribadi terlarang ditolak otomatis.
- Proses *commit* bersifat atomik (transaksi database) dan terekam pada `import_batches` serta `import_batch_changes`.
- Data hasil impor tidak langsung tayang publik sebelum melalui persetujuan publikasi yang berlaku.
- Tidak ada NIK, nomor KK, atau data individu penduduk di seluruh database Phase 1.

## 16.4 Operasional & Peluncuran
- Website aktif di *production* menggunakan HTTPS dengan *security headers* memadai.
- Jadwal backup otomatis database dan storage aktif serta uji *restore* berhasil diverifikasi.
- Pelatihan penggunaan dashboard & impor data telah dilaksanakan bersama perangkat desa disertai buku panduan.

---

# 17. Risiko dan Mitigasi

| Risiko | Dampak | Strategi Mitigasi |
|---|---|---|
| Benturan acuan antara wireframe lama (memuat SID) dan PRD Phase 1 | Pengerjaan *frontend* melenceng dan ekspektasi *stakeholder* keliru | Tetapkan PRD v1.3 sebagai *Single Source of Truth* dan lakukan penyelarasan `UIUX.md` wajib pada Subfase 1.1. |
| File Excel desa tidak seragam atau memuat NIK/data warga | Impor gagal atau risiko pelanggaran UU PDP | Audit file di Subfase 1.1, sediakan template resmi, terapkan *column mapping*, dan blokir otomatis header identitas individu. |
| *Memory exhausted* / *timeout* saat impor Excel di *shared hosting* | Proses impor terhenti dan gagal | Tetapkan batas ukuran (2 MB) & batas baris (2.000), gunakan *chunk reading* dan `setReadDataOnly(true)`. |
| *Bottleneck* publikasi karena jumlah operator desa terbatas | Berita/pengumuman terlambat tayang | Dukung *multi-role* per akun dan izin *direct publish* terkontrol bagi pejabat/admin yang ditetapkan. |
| Kebocoran dokumen privat atau file terakses langsung lewat URL | Kebocoran dokumen internal desa | Simpan permanen di `private storage` dan wajibkan pengunduhan lewat *Controller* bervalidasi status & visibilitas. |
| Serangan XSS melalui editor berita atau formula injection di Excel | Pengambilalihan sesi admin atau perangkat pengguna | Terapkan HTMLPurifier (*sanitize-on-write*), Blade escaping, CSP header, dan *escaping* awalan formula pada ekspor CSV/Excel. |
| Data profil/UMKM kedaluwarsa setelah peluncuran | Menurunkan kepercayaan masyarakat | Tetapkan penanggung jawab konten per bidang, tampilkan tanggal pembaruan, dan jadwalkan evaluasi berkala. |
| Pelebaran ruang lingkup (*scope creep*) menuju SID di tengah Phase 1 | Jadwal dan biaya membengkak | Kunci batas Phase 1; seluruh permintaan fitur baru masuk mekanisme *Change Request* atau proyek terpisah. |

---

# 18. Asumsi dan Hal yang Perlu Dikonfirmasi (Checklist Subfase 1.1)

Sebelum pengembangan kode Subfase 1.2 dimulai, hal-hal berikut wajib dikonfirmasi bersama Pemerintah Desa Satria Mekar:

1. Konfirmasi ejaan resmi nama desa, alamat kantor, jam operasional, koordinat peta, nomor telepon/WhatsApp kedinasan, email, dan akun media sosial resmi.
2. Ketersediaan file logo resmi, foto lanskap desa, foto & teks sambutan Kepala Desa, serta dokumen sejarah dan visi-misi RPJMDes.
3. Ketersediaan data resmi susunan perangkat desa, struktur Dusun/RW/RT, dan persetujuan publikasi nama/foto.
4. Keputusan apakah halaman **Peta Desa** pada rilis awal cukup menampilkan peta lokasi kantor desa atau sudah memiliki data spasial batas dusun resmi.
5. Keputusan apakah **Formulir Pesan Umum (`contact_messages`)** pada halaman Kontak diaktifkan pada Phase 1 atau cukup menggunakan kanal kontak resmi.
6. Ketersediaan dan pemeriksaan struktur asli file Excel statistik agregat serta data UMKM (termasuk konfirmasi persetujuan publikasi kontak usaha).
7. Penetapan daftar calon akun admin, pembagian peran (*role*), serta kebijakan apakah ada akun tertentu yang diizinkan menerbitkan berita langsung tanpa antrean review terpisah.
8. Penetapan daftar dokumen publik awal yang telah lulus klasifikasi bebas data pribadi.
9. Penetapan spesifikasi domain (`.desa.id`), hosting (Shared Hosting / VPS), kapasitas penyimpanan, dan pihak pengelola backup.

---

# 19. Rencana Kerja Teknis Phase 1

| Subfase | Aktivitas Teknis Utama | Deliverable Utama |
|---|---|---|
| **1.1** | Validasi kebutuhan & inventarisasi konten/Excel; revisi `UIUX.md` & wireframe Phase 1; finalisasi ERD & Data Dictionary; inisialisasi Git, Laravel, Tailwind CSS, dan *staging environment*. | PRD v1.3 tervalidasi, `UIUX.md` sinkron, Inventaris Data, ERD Final, Repo & Staging siap. |
| **1.2** | Implementasi *design system* & layout global; *migration* inti (RBAC, audit log, profil, sambutan, sejarah, visi-misi, perangkat, wilayah); autentikasi & *middleware permission*; CMS & halaman publik Profil + Kontak. | Kerangka website publik, Admin Dashboard inti dengan RBAC backend, halaman Profil & Kontak dinamis. |
| **1.3** | Implementasi modul Berita, Kategori, Pengumuman, Agenda; integrasi HTMLPurifier (*sanitize-on-write*); *workflow* review + catatan revisi; halaman publik Informasi Desa & integrasi Beranda. | Modul Informasi Desa penuh (CMS + Publik + Beranda). |
| **1.4** | Implementasi Statistik Agregat (Chart.js & filter periode); modul Potensi, UMKM, Produk Lokal; pembangunan *pipeline* Impor Excel/CSV (*chunking*, *staging*, *mapping*, *preview*, transaksi *commit*, `import_batch_changes`, *rollback*). | Halaman `/statistik`, Direktori UMKM/Potensi, dan Modul Impor Excel/CSV teruji. |
| **1.5** | Implementasi Galeri Foto (*lightbox*), Video Desa, Dokumen Publik (*private storage* + *Controller* unduh), Pencarian Publik; integrasi penuh Beranda; QA/Security/Accessibility Testing, UAT, Deployment HTTPS, Backup/Restore Drill, dan Pelatihan. | Portal Production Desa Satria Mekar Phase 1, Laporan QA/UAT, Prosedur Backup/Restore, dan Panduan Admin. |

---

# 20. Rekomendasi Arsitektur Teknologi dan Standar Implementasi

## 20.1 Stack Teknologi yang Direkomendasikan

| Komponen | Rekomendasi | Alasan & Catatan Implementasi |
|---|---|---|
| **Backend Framework** | **Laravel** (versi LTS / stabil terbaru, PHP 8.2+) | Matang untuk aplikasi monolitik modular, kuat di validasi, Policy/Gate, Migration, dan mudah dirawat jangka panjang. |
| **RBAC Library** | `spatie/laravel-permission` | Mendukung *multi-role* dan *permission* granular secara standar. |
| **Frontend & Styling** | **Blade Templates + Tailwind CSS** | Ringan, *server-rendered* (unggul untuk SEO & performa perangkat seluler), konsisten dengan *design system* `UIUX.md`. |
| **Interaksi UI Ringan** | **Alpine.js** | Memadai untuk dropdown navigasi, *lightbox* galeri, tab, modal konfirmasi, dan pemilih filter tanpa beban SPA. |
| **Database** | **MySQL 8.x** atau **MariaDB 10.6+** | Dukungan penuh transaksi ACID, *foreign key*, dan kolom `JSON`. |
| **Sanitasi HTML** | `mews/purifier` (HTMLPurifier) | Wajib untuk *sanitize-on-write* pada seluruh konten *rich text*. |
| **Impor Excel/CSV** | `maatwebsite/excel` (PhpSpreadsheet) | Dikonfigurasi dengan `WithChunkReading`, `setReadDataOnly(true)`, dan batas ukuran/baris ketat. |
| **Visualisasi Grafik** | **Chart.js** | Ringan dan mudah disesuaikan untuk grafik statistik agregat (batang, donat, piramida usia). |
| **Peta Interaktif** | **Leaflet.js + OpenStreetMap** | Gratis, tanpa ketergantungan biaya lisensi Google Maps API. |
| **Storage** | Laravel Filesystem (`public` disk & `local/private` disk) | Pemisahan mutlak antara gambar publik teroptimasi dan dokumen privat terkontrol. |
| **Infrastruktur** | VPS (disarankan) atau Shared Hosting berkualitas | VPS memudahkan konfigurasi *queue*, *cron backup*, dan batas memori impor; *shared hosting* tetap didukung penuh dengan *guardrail* Subbab 7.2. |

## 20.2 Gaya Arsitektur dan Struktur Modul

Arsitektur yang digunakan adalah **Modular Monolith** (satu codebase aplikasi dan satu database terpadu dengan pemisahan logis pada lapisan `Models`, `Services`, `Policies`, `Http/Requests`, dan `Http/Controllers` terpisah antara namespace `Public` dan `Admin`). *Microservices* dan SPA penuh sengaja dihindari agar kompleksitas pemeliharaan tetap rendah bagi pengelola desa.

---

# 21. Referensi dan Catatan Kepatuhan

Referensi berikut digunakan sebagai acuan kepatuhan dasar dalam perancangan sistem (tidak menggantikan nasihat hukum maupun SOP resmi instansi berwenang):

1. **Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP):** Dasar penerapan prinsip minimisasi data, pemisahan data agregat dari data individu, persetujuan publikasi kontak, dan pengamanan akses.
2. **Peraturan Pemerintah Nomor 40 Tahun 2019** terkait pelaksanaan administrasi kependudukan dan ketentuan kerahasiaan data kependudukan/NIK.
3. **Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik (UU KIP):** Acuan klasifikasi dokumen publik dan informasi yang dikecualikan sebelum publikasi.
4. Kebijakan SPBE dan pedoman pengelolaan informasi desa Pemerintah Kabupaten Bekasi yang berlaku apabila dilakukan pengembangan lanjutan di luar Phase 1.

---

# 22. Definition of Done Phase 1

Phase 1 dinyatakan selesai (*Done*) apabila seluruh kriteria berikut terpenuhi dan diverifikasi:

- [ ] PRD v1.3 dan Sitemap Phase 1 disetujui perwakilan Pemerintah Desa Satria Mekar.
- [ ] `UIUX.md` dan tampilan antarmuka selaras 100% dengan ruang lingkup Phase 1 (bebas fitur SID).
- [ ] Seluruh halaman publik prioritas aktif, responsif (`375px`–`1440px`), dan dapat diakses tanpa login.
- [ ] Seluruh konten menggunakan data resmi terverifikasi atau menampilkan *empty state* yang tepat (nol data *dummy* di *production*).
- [ ] Admin Dashboard aktif dengan autentikasi, *multi-role*, otorisasi backend teruji, dan *audit log* JSON terstruktur.
- [ ] Modul CMS Profil, Sambutan, Visi-Misi, Perangkat, Wilayah, Berita, Pengumuman, Agenda, Statistik Agregat, Potensi, UMKM, Galeri, Video, dan Dokumen Publik berfungsi penuh.
- [ ] Modul Impor Excel/CSV beroperasi dengan template resmi, deteksi kolom terlarang, *chunking*, *staging*, *preview*, transaksi *commit*, dan *rollback* terkendali.
- [ ] Dokumen publik disimpan permanen pada *private storage* dan dilayani melalui *Controller* bervalidasi.
- [ ] Database Phase 1 terverifikasi bersih dari tabel SID, NIK, nomor KK, maupun data penduduk individual.
- [ ] Pengujian fungsional, keamanan dasar (XSS/CSRF/SQLi/RBAC), aksesibilitas dasar, dan UAT selesai tanpa temuan kritis terbuka.
- [ ] *Production deployment* aktif menggunakan HTTPS, backup terjadwal berjalan, uji *restore* berhasil, serta pelatihan dan dokumentasi telah diserahkan kepada perangkat desa.

---

# 23. Keputusan Produk yang Dikunci pada PRD Versi 1.3

1. PRD Versi 1.3 adalah **acuan tunggal (*Single Source of Truth*)** untuk pengembangan Phase 1 Website Resmi Desa Satria Mekar; `UIUX.md` dan wireframe wajib diselaraskan terhadap dokumen ini.
2. Phase 1 mencakup **Website Publik (tanpa login)** dan **Admin Dashboard inti** yang dieksekusi dalam lima subfase (1.1–1.5).
3. Tidak ada akun warga, tidak ada login berbasis Nama + NIK, dan tidak ada penyimpanan data penduduk individual di database Phase 1.
4. Modul Pelayanan Surat Online, Cek Status, Pengaduan, Bantuan Sosial Individual, serta APBDes/Pembangunan Interaktif berada **di luar Phase 1** dan hanya dapat dibangun melalui proyek/persetujuan tertulis terpisah.
5. Statistik desa disajikan pada halaman terdedikasi (`/statistik`) murni dalam bentuk **data agregat** dengan periode, sumber, dan perlindungan *small cell suppression*.
6. Seluruh dokumen publik disimpan permanen pada **`private storage`** dan disajikan ke publik melalui *Controller* backend yang memeriksa status dan visibilitas secara *real-time*.
7. Modul impor Excel/CSV hanya memproses dataset publik yang diizinkan melalui *staging*, *chunk reading*, *preview*, transaksi atomik, dan pelacakan perubahan (`import_batch_changes`) untuk *rollback* aman.
8. Seluruh konten *rich text* wajib melalui sanitasi XSS pada saat penyimpanan (*sanitize-on-write*).
9. RBAC mendukung *multi-role* per akun dan opsi *direct publish* terkontrol untuk mengantisipasi keterbatasan jumlah operator di kantor desa.
10. Data resmi desa, kode wilayah, statistik, kontak, dan persetujuan publikasi tidak boleh diisi berdasarkan asumsi.

---

**Akhir Dokumen — PRD Website Profil dan Informasi Publik Desa Satria Mekar (Versi 1.3)**