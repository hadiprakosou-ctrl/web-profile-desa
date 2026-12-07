# Panduan Operasional Admin Dashboard & SOP Impor Excel/CSV (Phase 1)

**Proyek:** Website Resmi Pemerintah Desa Satria Mekar (Kecamatan Tambun Utara, Kabupaten Bekasi)  
**Acuan:** [prd-v1.3.md](prd-v1.3.md) (PRD v1.3) — Bab 6, 7, 9, 10, 13, 15.6, & 22

---

## 1. Peran Pengguna & Hak Akses Admin (`/admin`)

Setiap perangkat desa wajib memiliki **akun individual** yang dibuat oleh `Super Admin` melalui menu **Akun & Role** (`/admin/akun`). Tidak tersedia pendaftaran akun publik.

| Role | Wewenang Utama | Batasan Penting |
|---|---|---|
| **Super Admin** | Akses penuh seluruh modul, manajemen akun, role/permission RBAC, pengaturan global/saklar modul, GeoJSON batas wilayah, & Audit Log. | Jumlah akun harus dibatasi oleh pejabat berwenang. |
| **Admin Desa** | Mengelola Profil Desa, Sambutan (draft/ajukan review), Perangkat & Wilayah, Berita/Pengumuman/Agenda (draft/ajukan review), Potensi, UMKM & Produk, Galeri, Video, Dokumen (upload/ajukan review), draf APBDes, monitoring proyek pembangunan, serta draf panduan layanan & PPID. | Tidak dapat langsung menerbitkan (*publish*) konten yang wajib review Editor (`greetings`, `news`, `announcements`, `budgets`, `works`, `documents`, `services`). |
| **Editor / Approver** | Memeriksa akurasi, kepatuhan privasi UU PDP, menyetujui/menerbitkan (`Published`), menolak dengan catatan revisi (`Rejected`), atau mengarsipkan (`Archived`) Sambutan, Berita, Pengumuman, Statistik, UMKM, Dokumen, APBDes, Realisasi Pembangunan, serta Panduan Layanan & PPID. | Bertanggung jawab memastikan data bebas NIK/KK dan informasi pribadi warga. |
| **Operator Data** | Mengunduh template Excel/CSV, mengunggah dataset (`/admin/impor`), melakukan mapping kolom, memvalidasi preview, mengajukan commit impor, mengelola wilayah, serta menyusun rincian statistik, APBDes, dan proyek pembangunan (`works.view`/`create`/`update`). | Hasil impor dataset publik otomatis berstatus `pending_review` sebelum ditinjau Editor; tidak dapat melakukan `publish` maupun menghapus permanen. |

> **Catatan keamanan akses:** Akun berstatus nonaktif ditolak otomatis saat login. Login pada `/admin/login` dilindungi pembatasan percobaan (*rate limiting*: maks 5 percobaan/menit per username & IP). Seluruh halaman admin menyertakan header `X-Robots-Tag: noindex, nofollow`.

---

## 2. Alur Kerja Standar Pengelolaan Konten

Semua modul berstatus editorial (Berita, Pengumuman, Sambutan, Statistik, UMKM, Dokumen Publik, APBDes) mengikuti alur:

1. **Draft (`draft`)**: Disusun oleh penulis/admin dan belum tampil ke masyarakat.
2. **Menunggu Review (`pending_review`)**: Diajukan oleh `Admin Desa` / `Operator Data` agar diperiksa oleh `Editor`.
3. **Pratinjau Internal (`Preview`)**: Khusus berita, tautan **Pratinjau** dapat dibuka internal sebelum disetujui tayang (`noindex`).
4. **Diterbitkan (`published`)**: Disetujui oleh `Editor` atau `Super Admin` sehingga tampil di Website Publik.
5. **Revisi / Ditolak (`rejected`)**: Dikembalikan ke penyusun beserta catatan revisi wajib.
6. **Diarsipkan (`archived`)**: Tidak tampil sebagai konten aktif publik, namun histori tetap terjaga di database dan Audit Log.

---

## 3. Panduan Singkat per Modul Dashboard

| Menu Admin | URL | Tugas Operasional & Hal yang Perlu Diperhatikan |
|---|---|---|
| **Dashboard Ringkasan** | `/admin` | Memantau jumlah berita draft/review/terbit, pengumuman aktif, agenda terdekat, UMKM aktif, dokumen publik, batch impor terakhir, & aktivitas terbaru. |
| **Profil & Identitas Desa** | `/admin/profil` | Mengisi nama resmi desa, alamat kantor, telepon/email/WA resmi, jam operasional (digunakan oleh indikator live WIB), koordinat GPS kantor, logo, dan foto hero kantor. |
| **Sambutan, Sejarah, Visi-Misi** | `/admin/sambutan`, `/admin/sejarah`, `/admin/visi-misi` | Mengisi narasi berlandaskan dokumen sah desa. Visi-misi periode lama dapat disimpan sebagai arsip tanpa menghapus histori. |
| **Perangkat & Wilayah** | `/admin/perangkat`, `/admin/wilayah` | Mengelola struktur jabatan, perangkat desa, batas wilayah (Utara/Selatan/Timur/Barat), dan struktur bertingkat Dusun → RW → RT. **Jangan** menampilkan NIK, No. KK, atau alamat rumah pribadi. |
| **Berita, Pengumuman, Agenda** | `/admin/berita`, `/admin/pengumuman`, `/admin/agenda` | Isi berita disanitasi otomatis dari skrip berbahaya (XSS). Pengumuman wajib memiliki tanggal mulai & berakhir agar otomatis berhenti tayang saat kedaluwarsa. |
| **Statistik Agregat** | `/admin/statistik` | Kelola snapshot per tahun & kunci periode (`annual`, `semester_1`, dll) beserta sumber resmi. Angka rincian kategori dapat diedit langsung (*inline*). Nilai di bawah ambang privasi (`STATISTICS_SMALL_CELL_THRESHOLD=5`) otomatis disembunyikan/digabung di halaman publik. |
| **Potensi, UMKM, Produk** | `/admin/potensi`, `/admin/umkm` | Nomor telepon/WhatsApp UMKM **hanya tampil** di website publik jika kotak persetujuan publikasi kontak (`public_contact_consent`) dicentang dan bukti/catatan izin dicatat. Harga produk bersifat opsional teks dengan tanggal pembaruan. |
| **Galeri & Video** | `/admin/galeri`, `/admin/video` | Pastikan seluruh foto kegiatan warga/anak memiliki izin publikasi dan dilengkapi *alt text* serta *caption*. Video menggunakan URL YouTube yang disetujui (dirender via mode `youtube-nocookie.com`). |
| **Dokumen Publik** | `/admin/dokumen` | File diunggah ke **`storage/app/private/documents`** (terisolasi dari URL publik). Pastikan file lolos pemeriksaan klasifikasi UU KIP & bebas data pribadi sebelum mengubah status ke `Publik` + `Terbit`. |
| **Penggunaan Anggaran (APBDes)** | `/admin/anggaran` | *(Modul opsional lanjutan)* Kelola APBDes per Tahun Anggaran dengan sub-pos Pendapatan, Belanja per Bidang, dan Pembiayaan Netto dalam rupiah bulat (`module_apbdes_enabled`). |
| **Monitoring Pembangunan** | `/admin/proyek-pembangunan` | *(Modul opsional lanjutan)* Kelola kegiatan pembangunan, log progres fisik (%), serapan dana, foto sebelum/sesudah, dan alur review Editor (`module_development_enabled`). |
| **Panduan Layanan Surat & Portal PPID** | `/admin/layanan-warga`, `/admin/ppid` | *(Modul opsional lanjutan)* Menyusun syarat berkas, alur loket, estimasi waktu & biaya layanan surat (tanpa meminta NIK) serta Daftar Informasi Publik Berkala/Serta-Merta/Setiap Saat (`module_service_guide_enabled`). |
| **Pengaturan Website & Audit Log** | `/admin/pengaturan`, `/admin/audit-log` | Mengaktifkan/menonaktifkan form kontak (wajib Cloudflare Turnstile), peta interaktif, pencarian lintas modul, GeoJSON batas wilayah resmi, serta saklar seluruh modul lanjutan (`module_development_enabled`, `module_apbdes_enabled`, `module_service_guide_enabled`). |

---

## 4. SOP & Panduan Teknis Impor Excel / CSV (`/admin/impor`)

### 4.1 Aturan Keamanan & Batasan Mutlak
- Format yang diterima: **`.xlsx`** dan **`.csv`** (file `.xls`, `.xlsm` *macro-enabled*, dan file executable **ditolak otomatis**).
- Batas default: ukuran maks **`2.048 KB`** (`IMPORT_MAX_FILE_KB`) dan **`2.000 baris`** (`IMPORT_MAX_ROWS`).
- **Blokir Data Pribadi (UU No. 27 Tahun 2022):** Sistem menolak otomatis jika file membawa header terlarang berikut (`config/desa.php`):
  `nik`, `no_nik`, `nomor_nik`, `kk`, `no_kk`, `nomor_kk`, `ktp`, `no_ktp`, `foto_ktp`, `tanggal_lahir`, `tgl_lahir`, `tempat_lahir`, `alamat_rumah`, `alamat_pribadi`, `nama_ibu_kandung`, `penerima_bansos`, `dtks`.
- Seluruh proses ekspor template/data otomatis mengamankan karakter awal formula (`=`, `+`, `-`, `@`) untuk mencegah *CSV Formula Injection*.

### 4.2 Daftar 7 Dataset Resmi Phase 1 & Struktur Kolom

Operator wajib memilih dataset yang sesuai dan sangat disarankan mengunduh template resmi langsung dari `/admin/impor` (`.xlsx` atau `.csv`).

1. **`demographic_snapshots` — Ringkasan Statistik Agregat** *(Tidak menimpa periode lama secara diam-diam)*
   - Wajib: `tahun` (4 digit), `periode` (mis. `semester_1`, `annual`), `tanggal_data` (`YYYY-MM-DD`), `sumber`.
   - Opsional: `total_penduduk`, `laki_laki`, `perempuan`, `jumlah_kk`, `catatan_indikator`.
2. **`demographic_breakdowns` — Rincian Statistik Agregat per Dimensi**
   - Wajib: `tahun`, `periode`, `dimensi` (`age_group` / `education` / `occupation` / `region`), `kategori`, `jumlah`.
   - Opsional: `kode_wilayah` (khusus dimensi `region`), `urutan`.
3. **`administrative_units` — Wilayah Administratif (Dusun / RW / RT)**
   - Wajib: `jenis_wilayah` (`DUSUN` / `RW` / `RT`), `kode`, `nama`.
   - Opsional: `kode_induk` (wajib bagi `RW`/`RT`), `nama_kepala_wilayah`, `publikasikan_nama_kepala` (`ya`/`tidak`), `urutan`.
4. **`village_officials` — Profil Perangkat Desa**
   - Wajib: `nama`, `kode_jabatan` (sesuai kode di tabel jabatan organisasi).
   - Opsional: `periode_mulai` (`YYYY-MM-DD`), `periode_selesai` (`YYYY-MM-DD`), `urutan_tampil`.
5. **`business_profiles` — Direktori UMKM Desa**
   - Wajib: `nama_usaha`, `kategori`, `nama_pemilik`, `kode_dusun`, `izin_kontak_publik` (`ya`/`tidak`).
   - Opsional: `kode_usaha`, `deskripsi`, `kontak_bisnis`, `catatan_izin`.
6. **`business_products` — Katalog Produk Lokal UMKM**
   - Wajib: `kode_atau_nama_usaha`, `nama_produk`.
   - Opsional: `deskripsi`, `kemasan`, `sertifikasi`, `harga_label`, `unggulan` (`ya`/`tidak`).
7. **`village_potentials` — Potensi Desa**
   - Wajib: `nama`, `kategori`, `deskripsi`, `sumber`.
   - Opsional: `lokasi`, `unggulan` (`ya`/`tidak`).

### 4.3 Langkah Eksekusi Impor di Dashboard

1. **Pilih Dataset & Unduh Template**: Unduh format `.xlsx`/`.csv`, isi baris tanpa mengubah nama kolom wajib atau gunakan header yang konsisten.
2. **Unggah Berkas & Pilih Kebijakan Duplikasi**: Pilih apakah data duplikat dilewati (*skip*) atau diperbarui (*update*, tidak berlaku untuk `demographic_snapshots`). File asli disimpan terenkripsi/privat di `storage/app/private/imports/`.
3. **Mapping Kolom (`/admin/impor/{batch}/mapping`)**: Jika nama kolom Excel berbeda (misalnya `Jumlah Jiwa` alih-alih `total_penduduk`), pasangkan kolom sumber ke field sistem pada layar mapping.
4. **Preview & Validasi Staging (`/admin/impor/{batch}/preview`)**: Periksa ringkasan baris valid, baris invalid (beserta nomor baris & kolom penyebab error), serta baris duplikat sebelum commit. Tidak ada baris invalid yang ditulis ke database.
5. **Commit Transaksional**: Tekan **Commit ke Sistem** (hanya role dengan izin `imports.commit`). Penulisan dilakukan dalam transaksi database; jika gagal di tengah jalan, seluruh batch dibatalkan otomatis (*rollback*).
6. **Review & Publikasi Editor**: Khusus dataset publik seperti statistik & UMKM, hasil commit masuk sebagai **`pending_review`** agar diperiksa `Editor` sebelum tampil di website publik.
7. **Rollback Terkendali (`/admin/impor/{batch}/rollback`)**: Jika ditemukan kekeliruan setelah commit, `Super Admin` / pemegang izin `imports.rollback` dapat membatalkan batch impor secara terkendali dan seluruh aksi tercatat pada Audit Log.
