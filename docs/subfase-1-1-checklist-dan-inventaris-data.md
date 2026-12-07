# Checklist Validasi Subfase 1.1 & Inventarisasi Data Resmi
**Proyek:** Website Resmi Pemerintah Desa Satria Mekar (Phase 1)  
**Acuan Tunggal:** [prd-v1.3.md](prd-v1.3.md) (PRD v1.3) & [ui-ux-spec.md](ui-ux-spec.md) (`UIUX.md` v1.0)  
**Wilayah:** Desa Satria Mekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat

> **Status kesiapan konten:** BELUM SIAP GO-LIVE. Data dan keputusan pada tabel berikut belum diberikan atau disahkan oleh Pemerintah Desa. Jangan mengisi dengan contoh, jam layanan perkiraan, angka statistik, kontak, peta, foto, atau dokumen yang belum diverifikasi. Setelah bukti resmi diterima, perbarui status, tautkan bukti/sumber, dan catat nama serta tanggal persetujuan.

---

## 1. Status Penyelarasan `UIUX.md` terhadap PRD v1.3

| Kriteria Penyelarasan (PRD Bab 2.4) | Status pada `UIUX.md` v1.0 | Catatan Verifikasi |
|---|---|---|
| Penghapusan menu **Pelayanan** dari navigasi aktif Phase 1 | **Selaras** | Navigasi Phase 1 hanya memuat: `Beranda`, `Profil Desa`, `Informasi Desa`, `Statistik`, `Potensi Desa`, `Galeri`, `Dokumen Publik`, `Kontak`. |
| Penggantian menu **Transparansi** menjadi **Dokumen Publik** | **Selaras** | APBDes interaktif & proyek *before-after* dipindahkan ke Blueprint Phase 2; daftar dokumen BLT individual diganti rekapitulasi agregat. |
| Penambahan halaman khusus **Statistik Desa (`/statistik`)** | **Selaras** | Spesifikasi lengkap tersedia di Bab 5.4 `UIUX.md` (pemilih periode, panel metadata transparansi, 4 KPI, Chart.js + toggle tabel). |
| Keputusan kondisional **Formulir Pesan Kontak** | **Selaras** | Bab 5.8 `UIUX.md` menempatkan form kontak sebagai komponen opsional Phase 1 yang aman jika dinonaktifkan. |
| Konsistensi identitas visual & anti-kartun | **Selaras** | Foto formal perangkat desa (`3:4`), *zero gradient*, palet solid `#347A46` / `#245A35` / `#E6BC48`, dan Lucide icons. |

---

## 2. Checklist Keputusan yang Perlu Dikonfirmasi Bersama Pemerintah Desa (PRD Bab 18)

Sebelum pengembangan fitur konten pada **Subfase 1.2** dimulai, item berikut wajib dikonfirmasi secara tertulis/berita acara bersama Pemerintah Desa Satria Mekar:

| No. | Pokok Konfirmasi | Status | Keputusan / Catatan Lapangan | Bukti / Tanggal Persetujuan | Penanggung Jawab |
|---:|---|---|---|---|
| 1 | Ejaan resmi nama desa, alamat kantor, jam operasional pelayanan, koordinat kantor (`latitude`, `longitude`), nomor telepon/WhatsApp kedinasan, email resmi, dan akun media sosial resmi | `[ ] Menunggu Konfirmasi` | Tidak diisi asumsi; menunggu data resmi dari Sekdes/Kaur Umum | Belum diterima | Sekretaris Desa |
| 2 | Ketersediaan aset visual & dokumen identitas: logo resmi desa (SVG/PNG resolusi tinggi), foto lanskap desa/kantor desa, foto & teks resmi Sambutan Kepala Desa, naskah sejarah, serta dokumen Visi-Misi RPJMDes berlaku | `[ ] Menunggu Konfirmasi` | Seluruh foto wajib memiliki izin publikasi resmi | Belum diterima | Kepala Desa / Sekdes |
| 3 | Data resmi susunan perangkat desa (`village_officials`), struktur jabatan (`organizational_positions`), daftar Dusun/RW/RT (`administrative_units`), serta persetujuan publikasi nama kepala wilayah dan foto perangkat | `[ ] Menunggu Konfirmasi` | Dilarang mencantumkan NIK, nomor KK, tanggal lahir lengkap, alamat rumah pribadi, atau HP pribadi | Belum diterima | Sekdes / Kasi Pemerintahan |
| 4 | Ruang lingkup halaman **Peta Desa (`/profil/peta`)** pada rilis awal: cukup titik koordinat kantor desa + fasilitas publik, atau tersedia data spasial batas dusun resmi | `[ ] Menunggu Konfirmasi` | Batas poligon hanya tampil jika berasal dari data spasial resmi | Belum diterima | Kasi Pemerintahan |
| 5 | Keputusan pengaktifan **Formulir Pesan Umum (`contact_messages`)** pada `/kontak` di Phase 1 | `[ ] Menunggu Konfirmasi` | Form hanya diaktifkan jika ada petugas pemantau dan kunci Turnstile production tersedia | Belum diterima | Sekretaris Desa |
| 6 | Hasil audit struktur asli file Excel statistik agregat dan data UMKM (termasuk bukti persetujuan publikasi kontak usaha `public_contact_consent`) | `[ ] Menunggu Konfirmasi` | File Excel yang memuat kolom NIK/KK/data individu ditolak otomatis oleh sistem | Belum diterima | Operator Data |
| 7 | Daftar calon akun pengelola dashboard, pembagian peran (*role* / *multi-role*), dan penetapan kebijakan *direct publish* | `[ ] Menunggu Konfirmasi` | Setiap petugas wajib memakai akun individual (dilarang berbagi akun) | Belum diterima | Kepala Desa / Super Admin |
| 8 | Daftar dokumen publik awal (PDF) yang telah lulus klasifikasi bebas data pribadi (UU KIP & UU PDP) | `[ ] Menunggu Konfirmasi` | Disimpan di `private storage` dan diverifikasi sebelum `visibility = 'public'` | Belum diterima | PPID / Editor |
| 9 | Spesifikasi domain resmi (`.desa.id`), lingkungan hosting (VPS disarankan / Shared Hosting), kapasitas disk, dan penanggung jawab backup | `[ ] Menunggu Konfirmasi` | Menentukan batas maksimal file impor (default 2 MB / 2.000 baris) dan strategi queue/cron | Belum diterima | Tim IT / Pemerintah Desa |

---

## 3. Inventarisasi Kebutuhan Konten & Sumber Data (PRD Bab 13.1)

| No. | Data / Dokumen | Modul Target | Syarat Validasi Minimal | Status Ketersediaan |
|---:|---|---|---|---|
| 1 | Logo/lambang resmi desa | Header, Footer, Favicon (`village_profile`) | SVG/PNG resolusi tinggi, izin penggunaan resmi | `[ ] Belum Diterima` |
| 2 | Identitas & kontak resmi kantor | Profil & Kontak (`village_profile`) | Ejaan resmi & nomor kedinasan aktif | `[ ] Belum Diterima` |
| 3 | Foto lanskap desa & kantor desa | Hero Beranda & Profil | Foto dokumentasi asli berizin publikasi | `[ ] Belum Diterima` |
| 4 | Teks & foto Sambutan Kepala Desa | Beranda (`village_greetings`) | Persetujuan teks & potret formal (`3:4`) | `[ ] Belum Diterima` |
| 5 | Narasi sejarah & *timeline* desa | Profil Sejarah (`village_history`, `history_milestones`) | Memiliki sumber referensi (`source_note`) | `[ ] Belum Diterima` |
| 6 | Visi & Misi + periode berlaku | Profil Visi-Misi (`village_visions`, `village_missions`) | Mengacu RPJMDes resmi | `[ ] Belum Diterima` |
| 7 | Bagan struktur & profil perangkat | Pemerintahan (`organizational_positions`, `village_officials`) | Nama, jabatan, masa jabatan, izin tampil foto | `[ ] Belum Diterima` |
| 8 | Daftar Dusun, RW, RT & batas wilayah | Wilayah (`administrative_units`, `village_boundaries`) | Struktur resmi tanpa perkiraan | `[ ] Belum Diterima` |
| 9 | Koordinat kantor & peta resmi (opsional) | Peta & Kontak | Diverifikasi bersama perangkat desa | `[ ] Belum Diterima` |
| 10 | Dataset statistik penduduk agregat | Statistik (`demographic_snapshots`, `demographic_breakdowns`) | Agregat murni; wajib ada periode, tanggal data, & sumber | `[ ] Belum Diterima` |
| 11 | Berita awal, pengumuman, & agenda | Informasi Desa (`news_posts`, `announcements`, `events`) | Tanggal, penanggung jawab, bebas data sensitif | `[ ] Belum Diterima` |
| 12 | Data UMKM, produk, & potensi desa | Potensi & UMKM (`village_potentials`, `business_profiles`, `business_products`) | Verifikasi usaha & `public_contact_consent` | `[ ] Belum Diterima` |
| 13 | Album foto & tautan video resmi | Galeri (`gallery_albums`, `gallery_items`, `village_videos`) | Privasi foto & kanal video resmi | `[ ] Belum Diterima` |
| 14 | Dokumen publik non-sensitif (PDF) | Dokumen Publik (`public_documents`) | Lulus klasifikasi PPID/Editor (bebas NIK/KK/bansos individual) | `[ ] Belum Diterima` |
| 15 | File Excel eksisting milik desa | Modul Impor (`import_batches`) | Lulus audit header bebas kolom terlarang | `[ ] Belum Diterima` |
| 16 | Daftar calon admin & kewenangan | RBAC (`admin_users`, `roles`) | Surat/penetapan resmi pengelola | `[ ] Belum Diterima` |

---

## 4. Klasifikasi Dataset Impor Excel/CSV Phase 1 & Aturan Audit Privasi

Sesuai PRD v1.3 Bab 7, hanya **7 dataset publik/agregat** di bawah ini yang diizinkan pada pipeline impor Phase 1 (batas default: `.xlsx`/`.csv` UTF-8, maks **2 MB**, maks **2.000 baris**, tanpa makro `.xlsm` atau `.xls`):

| `dataset_key` | Tabel Target | Kebijakan Duplikasi | Aturan Audit & Validasi Wajib |
|---|---|---|---|
| `demographic_snapshots` | `demographic_snapshots` | Tolak timpa periode lama diam-diam | `male_total + female_total <= population_total`; seluruh nilai non-negatif; wajib `period_year`, `period_key`, `period_date`, `source_note`. |
| `demographic_breakdowns` | `demographic_breakdowns` | `skip` / `update` | Merujuk `snapshot` valid; wajib agregat; cegah rincian mengidentifikasi individu (*small cell review*). |
| `administrative_units` | `administrative_units` | `skip` / `update` | Validasi hierarki `DUSUN > RW > RT` dan validitas `parent_id` / `kode_induk`. |
| `village_officials` | `village_officials` | `skip` / `update` | Hanya data kedinasan publik; dilarang kolom NIK atau kontak pribadi. |
| `business_profiles` | `business_profiles` | `skip` / `update` | Kontak bisnis hanya dipublikasikan apabila `public_contact_consent = true`. |
| `business_products` | `business_products` | `skip` / `update` | Wajib merujuk profil UMKM valid (`business_profiles`). |
| `village_potentials` | `village_potentials` | `skip` / `update` | Wajib kategori valid dan catatan sumber (`source_note`). |

### Daftar Header Kolom Terlarang (Auto-Reject pada Validator Awal)
Setiap berkas Excel/CSV yang memuat header (case-insensitive / dinormalisasi) seperti berikut **wajib ditolak sebelum staging**:
- `nik`, `no_nik`, `nomor_nik`
- `kk`, `no_kk`, `nomor_kk`
- `ktp`, `no_ktp`, `foto_ktp`
- `tanggal_lahir`, `tgl_lahir`, `tempat_lahir`
- `alamat_rumah`, `alamat_pribadi`, `nama_ibu_kandung`, `penerima_bansos`, `dtks`
