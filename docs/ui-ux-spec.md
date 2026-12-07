# UI/UX DESIGN SPECIFICATION (`UIUX.md`)
# Website Resmi Pemerintah Desa Satria Mekar

**Dokumen:** UI/UX Design System, Arsitektur Antarmuka, & Panduan Implementasi Frontend  
**Produk:** Website Resmi Pemerintah Desa Satria Mekar  
**Wilayah:** Desa Satria Mekar, Kecamatan Tambun Utara, Kabupaten Bekasi, Jawa Barat  
**Versi:** 1.0 — Selaras dengan `PRD_Website_Profil_Desa_Satria_Mekar_v1.3.md`  
**Konsep Visual:** **MODERN RURAL GOVERNMENT** — *Where Nature Meets Modern Public Service*  
**Target Stack Frontend:** Laravel Blade + Tailwind CSS + Alpine.js + Chart.js + Leaflet.js  
**Tanggal:** 27 November 2026

> **Aturan Emas Dokumen Ini:**
> 1. **Nol Gradasi (*Zero Gradients*):** Dilarang keras menggunakan `linear-gradient`, `radial-gradient`, maupun `conic-gradient` pada elemen apa pun (termasuk *overlay* hero, tombol, kartu, atau grafik).
> 2. **Nol *AI Slop*:** Dilarang menggunakan tampilan template SaaS/startup generik, *glassmorphism*, *neumorphism*, *glow shadow*, kartu seragam berulang, emoji sebagai ikon UI, atau ilustrasi kartun.
> 3. **Selaras PRD v1.3:** Navigasi aktif **Phase 1** hanya menampilkan modul Website Publik Phase 1. Perbaikan wireframe untuk modul lanjutan (**Phase 2: Transparansi/APBDes** dan **Phase 3: Pelayanan 5 Halaman Terpisah**) tetap didokumentasikan secara utuh sebagai **Blueprint Skalabilitas** agar konsisten ketika fase tersebut disetujui.

---

# 1. Audit Wireframe & Rasionalisasi Perubahan Desain

Wireframe 8 halaman (`uxpilot-export`) telah menjadi fondasi struktur yang sangat baik. Namun, hasil audit **UI/UX, Kepatuhan Privasi (UU PDP), Aksesibilitas, dan Keselarasan PRD v1.3** menemukan beberapa masalah kritis yang wajib diperbaiki sebelum masuk ke tahap *High-Fidelity Design* dan *frontend coding*.

Berikut rincian setiap perubahan beserta **alasan teknis dan UX** di baliknya:

| No. | Lokasi pada Wireframe Lama | Perubahan yang Diterapkan | Alasan Perbaikan (UX, Keamanan, & Kepatuhan) |
|---:|---|---|---|
| **1** | **Navigasi Utama & Beranda (Hal. 1)** — Memuat tombol "Layanan Online", blok Akses Cepat Pelayanan, dan Ringkasan APBDes | Pada **Rilis Phase 1**, navigasi utama disesuaikan menjadi: `Beranda`, `Profil Desa`, `Informasi Desa`, `Statistik`, `Potensi Desa`, `Galeri`, `Dokumen Publik`, `Kontak`. Modul Pelayanan dan APBDes Interaktif dipindahkan ke Blueprint Phase 2 & 3. | **Sinkronisasi dengan PRD v1.3:** Menampilkan tombol "Ajukan Surat Online" saat backend layanan belum disetujui akan menciptakan *dead-end UX*, merusak kepercayaan warga, dan melanggar batas ruang lingkup Phase 1. |
| **2** | **Halaman 5 (Pelayanan Masyarakat — Blueprint Phase 3)** — Seluruh fitur ditumpuk dalam satu halaman vertikal sangat panjang | Dipecah menjadi **5 halaman khusus (route terpisah)**: (1) Hub Informasi & Syarat Layanan, (2) Pengajuan Surat Online, (3) Cek Status Pengajuan, (4) Pengaduan Masyarakat, (5) Informasi Bantuan Sosial. | **Cognitive Load & Mobile Usability:** Satu halaman dengan 3 formulir berbeda + katalog + tabel membuat halaman terlalu berat di smartphone, menyulitkan fokus pengisian formulir, dan rawan kesalahan kirim (*mis-submission*) bagi warga dengan literasi digital beragam. |
| **3** | **Halaman 6 (Dokumen Publik)** — Menampilkan file unduhan `Daftar Penerima BLT Dana Desa 2026 (XLSX)` | **Dihapus dan diganti** dengan dokumen agregat non-sensitif (contoh: `Rekapitulasi Penyaluran BLT-DD per Dusun 2026 (PDF)`). | **Kepatuhan UU No. 27 Tahun 2022 (UU PDP):** Mengedarkan file spreadsheet berisi nama lengkap, alamat, atau identitas penerima bantuan secara terbuka ke publik merupakan pelanggaran privasi data pribadi. |
| **4** | **Halaman 2 (Profil — Struktur Perangkat Desa)** — Menggunakan avatar ilustrasi kartun hitam-putih | Diganti dengan **bingkai foto potret formal resmi** (rasio `3:4` atau `4:5`) dengan *fallback* siluet formal netral atau monogram inisial di atas latar `#EAF2E8`. | **Kredibilitas Pemerintahan & Strict Rules:** Avatar kartun merusak wibawa portal resmi pemerintah desa dan melanggar larangan ilustrasi kartun. |
| **5** | **Halaman 1 (Hero Section)** — Teks berisiko bertabrakan dengan foto latar atau memicu pemakaian *gradient overlay* | Menggunakan **Split Editorial Hero** (Desktop: 55% blok teks di atas latar putih/krem solid, 45% foto lanskap sawah/desa berbingkai rapi dengan aksen garis *botanical* halus; Mobile: foto di atas, blok teks solid di bawah). | **Strict Rule Zero-Gradient & Kontras WCAG AA:** Karena gradasi dilarang mutlak, menaruh teks langsung di atas foto lanskap sawah akan gagal uji kontras. *Split Editorial Hero* menjamin keterbacaan 100% sekaligus menampilkan fotografi alam desa tanpa tertutup lapisan gelap. |
| **6** | **Halaman 1 & 2 (Statistik Desa)** — Data statistik hanya tersebar sebagai cuplikan kecil tanpa pemilih tahun/sumber terpusat | Menambahkan **halaman khusus Statistik Desa (`/statistik`)** sesuai PRD v1.3, lengkap dengan pemilih periode *snapshot*, kartu KPI, grafik usia/pekerjaan/pendidikan, tabel distribusi wilayah, dan blok sumber data. | **Transparansi & Akurasi Data:** Statistik pemerintahan wajib menampilkan periode, sumber, dan histori antar-tahun. Pemisahan halaman khusus memudahkan warga, peneliti, dan instansi melihat data agregat secara utuh. |
| **7** | **Halaman 5 (Cek Bansos — Blueprint Phase 3)** — Input NIK langsung menampilkan data penerima | Diubah pada Blueprint Phase 3 agar menyertakan *captcha/rate limit* dan hasil **data masking** (contoh: `B*** S****** — Dusun II — Terdaftar`), bukan data identitas utuh. | **Pencegahan Data Scraping:** Input NIK publik tanpa *masking* membuka celah *enumeration attack* terhadap data warga miskin. |
| **8** | **Halaman 8 (Kontak Desa)** — Formulir pesan terpasang permanen | Ditandai sebagai **komponen kondisional (opsional Phase 1)** mengikuti PRD v1.3 Subbab 5.8. Layout dirancang tetap seimbang baik dengan form pesan maupun hanya kanal kontak resmi + peta. | **Kesiapan Operasional Desa:** Formulir pesan yang aktif tanpa petugas pemantau balasan akan merusak kepercayaan publik. Desain harus tetap utuh jika desa memilih kanal resmi saja pada rilis awal. |
| **9** | **Seluruh Halaman (Mobile Experience)** — Wireframe awal berorientasi desktop dengan tabel lebar dan *top bar* padat | Dirancang ulang secara **Mobile-First (`375px` & `390px`)**: *header* ringkas, laci navigasi (*drawer*) ber-accordion, tabel adaptif (*horizontal scroll* terkontrol atau *stacked cards*), dan tombol sentuh minimal `44x44px`. | **Realitas Pengguna Desa:** Mayoritas warga mengakses website desa dari smartphone layar kecil dengan koneksi seluler. |

---

# 2. Arah Desain & Identitas Visual (*Modern Rural Government*)

## 2.1 Filosofi Visual

**Modern Rural Government — *Where Nature Meets Modern Public Service*** memadukan dua karakter yang seimbang:

1. **Wibawa Pemerintahan Modern (*Modern Editorial Government*):** Tata letak berbasis grid presisi, dominasi ruang putih (*white-dominant*), garis batas tipis (*hairline borders*), tipografi jernih berstandar redaksional, dan struktur data yang disiplin.
2. **Identitas Pedesaan Indonesia yang Autentik (*Subtle Rural Identity*):** Warna hijau daun alami, aksen kuning padi yang hangat, fotografi dokumenter asli kehidupan serta lanskap desa, dan ornamen *botanical line-art* yang sangat hemat dan tenang.

## 2.2 Penerapan Unsur Alam Secara Elegan (Tanpa Berlebihan)

Unsur alam berfungsi sebagai **bingkai identitas**, bukan elemen yang menyaingi teks atau data.

| Area Penerapan | Cara Penerapan yang Benar | Yang Dilarang |
|---|---|---|
| **Hero Section** | Foto lanskap autentik persawahan/panorama desa pada sisi kanan (*Split Layout*), disertai satu aksen garis *botanical* tangkai padi tipis (`stroke: #347A46`, `opacity: 0.14`) di sudut ruang kosong blok teks. | Foto *blur* bergradasi, teks bertumpuk di atas sawah tanpa kontras, ilustrasi petani kartun. |
| **Pemisah Seksi (*Section Divider*)** | Garis horizontal solid `1px solid #E5E9E4` dengan satu motif kecil tunas/bulir padi SVG (lebar `24px`, warna `#347A46`) di titik tengah hanya untuk 1–2 transisi seksi utama pada Beranda. | Motif batik/ukiran rumit penuh di setiap pemisah seksi. |
| **Dekorasi Ruang Kosong** | Maksimal **1 elemen** *botanical line-art* SVG (`stroke-width: 1.25px`, `opacity: 0.08–0.12`, *pointer-events: none*) pada sudut seksi yang memiliki *whitespace* lega (misal latar seksi Sambutan Kades atau header halaman). | Menaruh ornamen daun di setiap kartu, setiap judul, atau mengganggu teks di mobile. (Pada layar `< 768px`, ornamen sudut disembunyikan agar layar bersih). |
| **Fotografi Konten** | Foto dokumenter asli kegiatan musyawarah desa, kerja bakti, posyandu, hasil panen, produk UMKM lokal, dan fasilitas desa dengan *crop* proporsional (`object-cover`). | Foto stok generik luar negeri, gambar 3D buatan AI, atau avatar kartun. |
| **Footer** | Latar belakang solid *Forest Green* (`#245A35`) dengan garis siluet pepohonan & padi monokrom sangat halus (`fill: #1D4A2B`, `opacity: 0.45`) menempel rapi di tepi bawah (*bottom edge*) di belakang teks footer. | Gradasi hijau-hitam atau siluet berwarna terang yang menurunkan keterbacaan tautan footer. |

## 2.3 Checklist Anti-AI-Slop (Aturan Ketat)

Tim desain dan pengembang **wajib** menolak tampilan jika ditemukan salah satu pelanggaran berikut:

- **Dilarang ada gradasi (`gradient`)** pada latar belakang, teks, tombol, *badge*, *overlay* foto, maupun batang grafik.
- **Dilarang ada *glassmorphism*** (`backdrop-blur`), ***neumorphism***, atau ***glowing shadow*** berwarna.
- **Dilarang ada *rounded corners* berlebihan:** Gunakan radius formal yang tajam-halus (`4px` untuk input/badge/tombol, `6px`–`8px` untuk kartu/panel). Hindari *pill button* besar (`rounded-full`) kecuali untuk indikator *tag* kecil atau titik status.
- **Dilarang membuat seluruh halaman berupa grid kartu 3-kolom seragam:** Variasikan ritme visual sesuai jenis konten — *Editorial Asymmetric* (Berita), *Metric Strip* (Statistik), *Two-Column Narrative* (Sambutan & Sejarah), *Clean Table* (Wilayah & Dokumen), *Vertical Timeline* (Sejarah & Pelacakan), dan *Curated Grid* (Galeri).
- **Dilarang menggunakan emoji** (misal `📢`, `📅`, `📍`) sebagai pengganti ikon UI. Gunakan satu paket ikon garis profesional yang seragam (**Lucide Icons**, `stroke-width: 1.75px`).
- **Dilarang menggunakan animasi mencolok** (*parallax*, *bounce*, *floating card*). Transisi dibatasi pada perubahan warna/border halus (`150ms ease`).

---

# 3. Design System & Design Tokens

## 3.1 Palet Warna (Solid Only — Zero Gradient)

### Warna Utama & Permukaan

| Token | Nama Warna | Hex | Penggunaan | Rasio Kontras & Catatan |
|---|---|---|---|---|
| `--color-primary` | **Primary Green** | `#347A46` | Tombol utama, tautan aktif, indikator tab aktif, ikon penekanan | Kontras vs `#FFFFFF` = **5.18:1** (Lolos WCAG AA untuk teks normal & besar) |
| `--color-primary-hover` | **Primary Hover** | `#2B663A` | State hover tombol utama & tautan penekanan | Solid lebih gelap, tanpa gradasi |
| `--color-dark-green` | **Forest / Dark Green** | `#245A35` | Footer, Government Top Bar, heading penekanan resmi | Kontras vs `#FFFFFF` = **8.05:1** (Lolos WCAG AAA) |
| `--color-light-green` | **Light Green** | `#EAF2E8` | Latar ikon, badge kategori netral, highlight baris aktif | Gunakan bersama teks `#245A35` (Kontras **7.1:1**) |
| `--color-accent` | **Rice Yellow** | `#E6BC48` | Garis aksen tipis (`border-t-2` / `border-l-4`), indikator sorotan, poin grafik sekunder | **Jangan gunakan untuk teks di atas putih.** Gunakan sebagai aksen grafis atau latar badge bersama teks `#252B27` (Kontras **8.9:1**) |
| `--color-soft-yellow` | **Soft Yellow** | `#F8F2DE` | Latar panel peringatan ringan, sorotan pengumuman/kutipan | Gunakan bersama teks `#252B27` atau `#6E530B` |
| `--color-bg` | **Pure White** | `#FFFFFF` | Latar belakang utama halaman & permukaan kartu | Warna dominan (minimal 65–70% area layar) |
| `--color-bg-alt` | **Warm Off-White** | `#F7F8F5` | Latar seksi alternatif, header tabel, area input non-aktif | Pembeda seksi halus tanpa perlu *shadow* tebal |
| `--color-text` | **Primary Text** | `#252B27` | Heading utama, isi paragraf, angka statistik | Kontras vs `#FFFFFF` = **14.3:1** (AAA) |
| `--color-text-muted` | **Secondary Text** | `#68716B` | Tanggal, metadata, caption, label bantu, *breadcrumb* | Kontras vs `#FFFFFF` = **4.89:1** (Lolos AA) |
| `--color-border` | **Subtle Border** | `#E5E9E4` | Garis pemisah, border kartu, border tabel | Menggantikan kebutuhan *drop shadow* berat |
| `--color-border-strong` | **Input Border** | `#C8D1C6` | Border default input formulir agar jelas terlihat | Meningkatkan *affordance* bagi pengguna lansia |

### Warna Semantik (Status & Feedback — Solid)

| Status | Warna Teks/Ikon | Warna Latar | Warna Border | Wajib Disertai |
|---|---|---|---|---|
| **Success** (Terbit / Selesai / Valid) | `#1F5E34` | `#E8F4EC` | `#BFE0C9` | Ikon centang (`check-circle`) + teks |
| **Warning** (Berjalan / Menunggu / Penting) | `#7A5600` | `#FDF4DC` | `#ECD38B` | Ikon peringatan (`alert-circle` / `clock`) + teks |
| **Danger** (Ditolak / Error / Tutup) | `#9B2226` | `#FCECEB` | `#F1C1BF` | Ikon silang (`x-circle`) + teks |
| **Info** (Informasi / Dijadwalkan) | `#1E4E79` | `#EAF2F8` | `#BDD7EC` | Ikon info (`info`) + teks |

### Palet Grafik Statistik (Chart.js — Flat Solid)

Urutan warna untuk grafik batang, donat, dan piramida usia agar harmonis dengan identitas desa:
1. `#347A46` (Primary Green)
2. `#E6BC48` (Rice Yellow)
3. `#245A35` (Dark Green)
4. `#6E9F79` (Sage Green)
5. `#C59B27` (Ochre Padi)
6. `#8C9A90` (Slate Neutral — untuk kategori "Lainnya")

---

## 3.2 Tipografi

### Font Family

- **Heading (`font-heading`):** `'Plus Jakarta Sans', 'Inter', system-ui, sans-serif`
- **Body, Navigasi, Tabel, Form (`font-sans`):** `'Inter', system-ui, sans-serif`
- **Angka Statistik & Kode:** Wajib mengaktifkan CSS `font-variant-numeric: tabular-nums` pada angka KPI, tabel, tanggal, dan nomor registrasi agar kolom angka sejajar presisi.

### Skala Tipografi Responsif

| Level | Desktop (`>= 1024px`) | Mobile (`375px–767px`) | Weight | Line Height | Tracking | Penggunaan |
|---|---|---|---|---|---|---|
| **Display / Hero H1** | `40px` (`2.5rem`) | `28px` (`1.75rem`) | `700` (Bold) | `1.2` | `-0.02em` | Judul utama Hero Beranda |
| **Page Title H1** | `32px` (`2rem`) | `24px` (`1.5rem`) | `700` (Bold) | `1.25` | `-0.015em` | Judul halaman dalam (Profil, Berita, Statistik) |
| **Section H2** | `26px` (`1.625rem`) | `20px` (`1.25rem`) | `700` (Bold) | `1.3` | `-0.01em` | Judul setiap seksi halaman |
| **Sub-section H3** | `20px` (`1.25rem`) | `18px` (`1.125rem`) | `600` (SemiBold) | `1.35` | `-0.005em` | Judul berita utama, subjudul artikel, judul kartu besar |
| **Card Title H4** | `17px` (`1.0625rem`) | `16px` (`1rem`) | `600` (SemiBold) | `1.4` | `0` | Judul kartu berita, UMKM, album galeri |
| **Body Large** | `17px` (`1.0625rem`) | `16px` (`1rem`) | `400` (Regular) | `1.65` | `0` | Paragraf pembuka, sambutan Kades, isi detail berita |
| **Body Default** | `15px` (`0.9375rem`) | `15px` (`0.9375rem`) | `400` (Regular) | `1.6` | `0` | Teks deskripsi umum, isi tabel, form |
| **Nav & Button** | `14px` (`0.875rem`) | `15px` (`0.9375rem`) | `500`–`600` | `1.2` | `0` | Tautan menu dan tombol aksi |
| **Eyebrow / Overline** | `12px` (`0.75rem`) | `11px` (`0.6875rem`) | `600` (SemiBold) | `1.2` | `+0.08em` | Label kategori di atas judul seksi (`UPPERCASE`) |
| **Caption / Meta** | `13px` (`0.8125rem`) | `12px` (`0.75rem`) | `400` (Regular) | `1.45` | `0` | Tanggal publikasi, sumber statistik, ukuran file |

> **Aturan Mobile Input:** Semua `<input>`, `<select>`, dan `<textarea>` wajib berukuran font minimal **`16px`** pada mobile agar Safari iOS tidak melakukan *auto-zoom* yang merusak tata letak.

---

## 3.3 Grid, Spacing, Radius, dan Elevasi

### Sistem Grid & Breakpoints

| Target Perangkat | Breakpoint | Container Max-Width | Kolom Grid | Gutter | Padding Sisi Layar |
|---|---|---|---|---|---|
| **Desktop** | `>= 1280px` (diuji `1440px` & `1280px`) | `1240px` | 12 kolom | `24px` | `32px` |
| **Tablet** | `768px` – `1279px` (diuji `768px`) | `100%` | 8 kolom | `20px` | `24px` |
| **Mobile** | `< 768px` (diuji `390px` & `375px`) | `100%` | 4 kolom | `16px` | `16px` |

### Skala Spacing & Ritme Seksi

- **Basis kelipatan:** `4px` (`4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80px`).
- **Jarak vertikal antarseksi (*Section Padding*):**
  - Desktop: `64px` – `80px` (`py-16` / `py-20`).
  - Tablet: `48px` – `56px` (`py-12` / `py-14`).
  - Mobile: `40px` (`py-10`).
- **Panjang baris baca optimal (*Editorial Measure*):** Maksimal `68ch` (`~720px`) pada halaman detail berita, sejarah, dan sambutan agar mata nyaman membaca.

### Border Radius & Elevasi

- **Radius:**
  - `4px` (`rounded`): Input, tombol kecil, badge kotak, tag kategori.
  - `6px` (`rounded-md`): Tombol utama, dropdown menu, item navigasi aktif.
  - `8px` (`rounded-lg`): Kartu konten, panel statistik, wadah foto, modal.
- **Elevasi (Utamakan Border, Bukan Shadow):**
  - **Level 0 (Default Card/Table):** `border: 1px solid #E5E9E4; box-shadow: none;`
  - **Level 1 (Card Hover / Sticky Header):** `border: 1px solid #C8D1C6; box-shadow: 0 2px 8px rgba(37, 43, 39, 0.05);`
  - **Level 2 (Dropdown / Modal / Lightbox):** `border: 1px solid #E5E9E4; box-shadow: 0 12px 28px rgba(37, 43, 39, 0.10);`

---

# 4. Struktur Navigasi & Global Layout (Phase 1)

## 4.1 Government Top Bar

- **Latar:** `#245A35` (Forest Green), teks `#EAF2E8` ukuran `12px`, tinggi `36px`.
- **Desktop:**
  - Kiri: `Situs Resmi Pemerintah Desa Satria Mekar — Kabupaten Bekasi`
  - Kanan: Nomor telepon resmi, email resmi (`pemdes@...`), dan indikator jam layanan singkat.
- **Mobile (`< 768px`):**
  - Diringkas menjadi satu baris padat: `Situs Resmi Pemerintah Desa Satria Mekar` (kontak lengkap tetap mudah diakses di tombol menu dan footer agar header mobile tidak memakan tinggi layar).

## 4.2 Main Header & Primary Navigation

### Desktop (`>= 1024px`)

Dua lapis bersih (atau satu lapis *sticky* saat digulir):
1. **Baris Identitas (Tinggi `72px`, Latar `#FFFFFF`, Border bawah `#E5E9E4`):**
   - Kiri: Logo resmi desa (`44x44px`) + teks berhierarki:
     - Overline `11px` uppercase `#68716B`: `PEMERINTAH KABUPATEN BEKASI`
     - Judul `17px` bold `#252B27`: `Pemerintah Desa Satria Mekar`
     - Subjudul `12px` `#68716B`: `Kecamatan Tambun Utara`
   - Kanan: Kotak pencarian ringkas (`Cari berita, UMKM, dokumen...`, lebar `280px`) + tombol aksi cepat **Kontak Resmi** (Phase 1) *(pada Phase 3 diganti/didampingi tombol **Layanan Online**)*.
2. **Baris Navigasi Utama (*Sticky Top*, Tinggi `52px`, Latar `#FFFFFF`, Border bawah `#E5E9E4`):**
   - Menu Horizontal Phase 1 (8 menu terstruktur, tanpa membungkus dua baris):
     1. **Beranda** (`/`)
     2. **Profil Desa** ▾ (Dropdown: Sejarah Desa, Geografis & Demografis, Visi & Misi, Pemerintahan & Perangkat, Wilayah Administratif, Peta Desa)
     3. **Informasi Desa** ▾ (Dropdown: Berita Desa, Pengumuman, Agenda Kegiatan)
     4. **Statistik** (`/statistik`)
     5. **Potensi Desa** ▾ (Dropdown: UMKM & Produk Lokal, Wisata & Kebudayaan, Pertanian & Peternakan, Produk Unggulan)
     6. **Galeri** ▾ (Dropdown: Galeri Foto, Video Desa)
     7. **Dokumen Publik** (`/dokumen-publik`)
     8. **Kontak** (`/kontak`)
   - **Active State:** Teks `#245A35` (`font-semibold`) + garis bawah solid `2px solid #347A46` tepat di tepi bawah nav bar.
   - **Dropdown Menu:** Latar `#FFFFFF`, border `1px solid #E5E9E4`, radius `6px`, elevasi Level 2, lebar `240px`, setiap item punya padding `10px 14px` dan hover `#F7F8F5` dengan teks `#245A35`.

### Mobile & Tablet (`< 1024px`)

- **Header Sticky (Tinggi `60px`, Latar `#FFFFFF`, Border bawah `#E5E9E4`):**
  - Kiri: Logo (`36x36px`) + `Desa Satria Mekar` (teks 1–2 baris ringkas, tidak terpotong).
  - Kanan: Tombol ikon Cari (`44x44px`, membuka *search overlay bar*) + Tombol Menu Hamburger (`44x44px`, membuka *slide-over drawer*).
- **Mobile Navigation Drawer:**
  - Muncul dari sisi kanan (lebar `88%`, maks `340px`), latar `#FFFFFF`, *backdrop* solid semi-transparan gelap (`rgba(37, 43, 39, 0.50)` — tanpa *blur*).
  - Submenu menggunakan pola **Accordion** (ketuk induk untuk membuka daftar submenu) dengan area sentuh minimal `48px` per baris.
  - Bagian bawah drawer menampilkan ringkasan jam layanan dan tombol pintas menuju halaman Kontak/Peta Kantor Desa.

## 4.3 Breadcrumbs

Tampil di setiap halaman selain Beranda, tepat di atas Header Halaman:
- Format: `Beranda / Profil Desa / Pemerintahan Desa`
- Warna tautan `#68716B`, pemisah ikon chevron tipis, halaman aktif `#252B27` (`font-medium`).

## 4.4 Footer (*Forest Green Identity*)

- **Latar:** `#245A35` solid, teks utama `#FFFFFF`, teks sekunder `#CFE0D2`, border atas `#1D4A2B` + garis tipis `3px solid #E6BC48` (*Rice Yellow*) di tepi paling atas footer sebagai aksen resmi.
- **Ornamen:** Siluet pepohonan dan bulir padi monokrom halus (`#1D4A2B`, `opacity: 0.45`) di sepanjang tepi bawah.
- **Grid 4 Kolom (Desktop) → 2 Kolom (Tablet) → 1 Kolom Bertumpuk (Mobile):**
  1. **Identitas Desa (4 kol):** Logo putih/berbingkai bersih, nama resmi desa, alamat lengkap kantor desa, dan ikon tautan media sosial resmi.
  2. **Profil & Informasi (3 kol):** Sejarah Desa, Visi & Misi, Perangkat Desa, Statistik Desa, Berita Desa.
  3. **Potensi & Publikasi (2 kol):** Direktori UMKM, Produk Unggulan, Galeri Foto, Dokumen Publik.
  4. **Kontak Kantor Desa (3 kol):** Telepon resmi, Email resmi, WhatsApp layanan, Jam Operasional.
- **Bottom Legal Bar:** `© 2026 Pemerintah Desa Satria Mekar. Hak cipta dilindungi.` | Tautan: `Kebijakan Privasi` • `Peta Situs`.

---

# 5. Spesifikasi Halaman Website Publik (Phase 1 — Rilis Awal)

## 5.1 Beranda (`/`)

Ritme seksi bergantian antara latar `#FFFFFF` dan `#F7F8F5` agar pemindaian visual mudah tanpa garis berat:

1. **Split Editorial Hero (`#FFFFFF`):**
   - *Desktop (12 kol):* Kolom kiri (6–7 kol): Eyebrow badge `PORTAL RESMI PEMERINTAH DESA` (latar `#EAF2E8`, teks `#245A35`, aksen titik `#E6BC48`), Headline H1 (`Selamat Datang di Desa Satria Mekar`), deskripsi singkat 2 baris, 2 tombol: Primary `#347A46` (`Jelajahi Profil Desa`) + Secondary outline (`Lihat Statistik & Informasi`), plus satu ornamen SVG tangkai padi halus di sudut bawah kiri ruang kosong. Kolom kanan (5–6 kol): Foto lanskap autentik persawahan/desa rasio `16:10` (`rounded-lg`, border `1px solid #E5E9E4`) dilengkapi *caption* lokasi kecil di bawah foto (bukan menimpa foto).
   - *Mobile:* Foto lanskap (`16:9`) tampil dulu secara bersih di atas, diikuti blok teks dan dua tombol *full-width* bertumpuk rapi.
2. **Pita Statistik Ringkas (`#F7F8F5`):**
   - 4 metrik utama sejajar dalam satu panel terbagi garis vertikal (`border-r #E5E9E4`): **Jumlah Penduduk**, **Kepala Keluarga**, **Luas Wilayah**, **Jumlah Dusun/RW/RT**.
   - Di bawah pita: baris keterangan wajib `Sumber: [Sumber Data] • Periode [Tahun/Semester] • Diperbarui [Tanggal]` di kiri, dan tautan `Lihat Statistik Lengkap →` di kanan.
   - *Mobile:* Grid `2x2` dengan garis pemisah bersih; keterangan sumber membungkus rapi di bawah.
3. **Sambutan Kepala Desa (`#FFFFFF`):**
   - Layout editorial 2 kolom (Desktop: 4 kol foto potret formal rasio `3:4` berbingkai tipis dengan aksen garis vertikal `3px solid #E6BC48` di kiri kutipan; 8 kol teks sambutan).
   - Menampilkan nama Kepala Desa, jabatan & periode, 2 paragraf pembuka, dan tautan `Baca Sambutan Lengkap →`.
4. **Informasi Desa: Berita, Pengumuman, & Agenda (`#F7F8F5`):**
   - **Blok Berita (Asymmetric Editorial Grid):** Kiri (7 kol) 1 Berita Utama berfoto besar (`16:9`), kategori, tanggal, judul H3, dan ringkasan 2–3 baris. Kanan (5 kol) 4 daftar berita terbaru (*compact horizontal list*: thumbnail kecil `96x72px` + kategori + tanggal + judul maksimal 2 baris) dipisahkan garis tipis `1px solid #E5E9E4`.
   - **Blok Pengumuman & Agenda (2 Kolom Sejajar 6+6):**
     - Kiri: Daftar 3–4 Pengumuman aktif dengan badge prioritas (`PENTING` berlatar `#FDF4DC` teks `#7A5600` + ikon, `INFO` berlatar `#EAF2E8` teks `#245A35`).
     - Kanan: Daftar 3 Agenda mendatang dengan blok tanggal kotak rapi (`MEI` berlatar `#347A46` teks putih di atas, angka `20` tebal di bawah), judul agenda, jam, dan lokasi.
5. **Potensi Desa & UMKM Unggulan (`#FFFFFF`):**
   - Header seksi + tab filter ringan (`Semua`, `UMKM`, `Produk Unggulan`, `Wisata & Pertanian`) menggunakan Alpine.js.
   - Layout gabungan: 1 kartu sorotan lebar (*editorial highlight* 2-kolom untuk komoditas/produk unggulan utama) + 3 kartu produk/UMKM di bawahnya dengan rasio gambar konsisten `4:3`, label dusun, dan tautan ke halaman detail.
6. **Dokumen Publik Pilihan (`#F7F8F5`):**
   - Menggantikan blok APBDes Interaktif pada wireframe lama agar sinkron dengan PRD v1.3.
   - Menampilkan 4 dokumen terbaru/unggulan dalam daftar bersih bergaya tabel/baris (Judul dokumen, kategori, tahun, format & ukuran file, serta tombol `Unduh` bergaya outline hijau). Tautan kanan atas: `Lihat Semua Dokumen →`.
7. **Galeri Dokumentasi Kegiatan (`#FFFFFF`):**
   - *Curated Editorial Grid* (Desktop: 1 foto besar `2x2` di kiri + 4 foto kotak di kanan; Mobile: 1 foto utama + grid `2x2` di bawahnya). Setiap foto menampilkan keterangan album & tanggal di bawah gambar atau pada panel bawah solid saat dibuka di *lightbox*.
8. **Lokasi & Kontak Kantor Desa (`#F7F8F5`):**
   - 2 Kolom (5 kol informasi alamat, jam operasional, batas wilayah, dan tombol `Petunjuk Arah`; 7 kol peta Leaflet/OpenStreetMap interaktif setinggi `340px`, pada mobile `260px`).

---

## 5.2 Profil Desa (`/profil/*`)

Menerapkan pola **Sticky Sidebar Navigation (Desktop: 3 kol kiri, 9 kol konten kanan)** yang otomatis berubah menjadi **Horizontal Scrollable Submenu Strip (Mobile)** di bawah header halaman agar warga dapat berpindah antar-subhalaman Profil dengan 1 ketukan.

1. **Sejarah Desa (`/profil/sejarah`):** Narasi editorial (`max-w-[68ch]`), foto arsip ber-caption, catatan sumber sejarah, diikuti **Vertical Timeline** dengan garis tipis `#C8D1C6`, titik penanda `#347A46` (titik terbaru ber-ring `#E6BC48`), label tahun tebal, judul peristiwa, dan keterangan.
2. **Geografis & Demografis (`/profil/geografis-demografis`):** Grid 2 kolom untuk Kartu Data Geografis (Luas, Ketinggian, Penggunaan Lahan) dan Tabel Batas Wilayah (Utara, Selatan, Timur, Barat + Sumber). Di bawahnya ringkasan demografi agregat + CTA menuju `/statistik`.
3. **Visi & Misi (`/profil/visi-misi`):**
   - Blok Visi: Panel latar `#F8F2DE` (*Soft Yellow*) dengan garis kiri tebal `4px solid #347A46`, label periode berlaku (`Periode RPJMDes 20xx–20xx`), dan teks Visi berukuran `22px` (`18px` mobile) tebal.
   - Blok Misi: Daftar bernomor besar (`01`, `02`, `03`, `04` berwarna `#347A46`) dalam grid 2 kolom (Desktop) / 1 kolom (Mobile) di atas permukaan putih berborder tipis.
4. **Pemerintahan & Perangkat Desa (`/profil/pemerintahan`):**
   - **Kartu Pimpinan (Kepala Desa):** Kartu horizontal penekanan di posisi teratas dengan foto potret formal `120x150px`, badge `KEPALA DESA`, nama, masa jabatan, dan tombol `Lihat Bagan Struktur`.
   - **Grid Perangkat Desa:** 4 kolom (Desktop) → 2 kolom (Tablet & Mobile). Setiap kartu memakai foto potret formal `3:4` (`object-cover object-top`), nama lengkap, dan jabatan. **Tanpa avatar kartun; tanpa nomor HP pribadi/NIK.**
   - **Bagan Struktur:** Modal atau seksi terdedikasi menampilkan diagram hierarki organisasi yang dapat di-zoom/digulir horizontal di mobile.
5. **Wilayah Administratif (`/profil/wilayah`):** Tabel terstruktur (Dusun, Kepala Dusun jika disetujui, Jumlah RW, Jumlah RT, Jumlah Penduduk agregat, baris Total dengan latar `#EAF2E8`). Pada mobile (`< 640px`), tiap dusun dirender sebagai *stacked data card* agar tidak terpotong.
6. **Peta Desa (`/profil/peta`):** Peta interaktif Leaflet (`75%` lebar desktop) + Panel Legenda & Tombol Unduh Peta PDF resmi (`25%` lebar desktop; pindah ke bawah peta pada mobile).

---

## 5.3 Informasi Desa (`/informasi/*`)

1. **Indeks Berita (`/informasi/berita`):**
   - Tab navigasi atas antar-submenu (`Berita Desa`, `Pengumuman`, `Agenda Kegiatan`).
   - Bar pencarian + dropdown kategori + dropdown urutan (`Terbaru`, `Terlama`) dalam satu baris filter bersih (Mobile: bertumpuk 2 baris).
   - **Layout 8+4 Kolom (Desktop):**
     - Kiri (8 kol): 1 *Featured News Card* horizontal besar di atas, dilanjutkan daftar berita bergaya editorial (*list* atau grid 2-kolom dengan gambar `16:10`, kategori, tanggal, judul, ringkasan 2 baris), diakhiri *Pagination*.
     - Kanan (4 kol — pindah ke bawah di Mobile): Widget *Pengumuman Terbaru*, *Agenda Terdekat*, dan daftar *Kategori Berita* beserta jumlah artikel.
2. **Detail Berita (`/informasi/berita/{slug}`):**
   - Layout baca fokus (`max-w-[740px]` di tengah atau 8+4 dengan sidebar berita terkait).
   - Breadcrumb → Badge Kategori & Tanggal → Judul H1 → Info Penulis/Unit → Foto Utama (`16:9`) + Caption & Kredit → Isi Artikel berjarak baca lega (`17px`, `line-height: 1.7`) → Tombol Salin Tautan / Bagikan → 3 Berita Terkait.
3. **Pengumuman (`/informasi/pengumuman` & Detail):** Daftar memanjang berborder rapi dengan badge prioritas, periode tampil (`Berlaku s.d. [Tanggal]`), dan tombol unduh lampiran bila tersedia.
4. **Agenda Kegiatan (`/informasi/agenda` & Detail):** Filter status (`Akan Datang`, `Selesai`) dan bulan; setiap agenda menampilkan blok tanggal visual, judul, waktu, lokasi, penyelenggara, dan tautan berita/galeri terkait.

---

## 5.4 Statistik Desa (`/statistik`) — *Penambahan Baru Sesuai PRD v1.3*

Halaman terdedikasi berdesain **Data Editorial** (bersih, mudah dibaca oleh warga awam maupun instansi):

1. **Header & Filter Periode:** Judul halaman + pemilih periode (*Select Dropdown*: misal `Semester I 2026`, `Tahunan 2025`) + badge status `Data Terverifikasi`.
2. **Panel Metadata Transparansi:** Kotak tipis berlatar `#EAF2E8` menampilkan `Periode Data`, `Tanggal Pembaruan`, `Sumber Resmi`, dan catatan bahwa data bersifat **agregat**.
3. **4 Kartu KPI Utama:** Total Penduduk, Kepala Keluarga, Laki-laki (dengan persentase), Perempuan (dengan persentase) — menggunakan `tabular-nums`.
4. **Visualisasi Grafik & Tabel (2 Kolom Desktop → 1 Kolom Mobile):**
   - *Penduduk Menurut Kelompok Usia:* Grafik batang horizontal / piramida usia (Chart.js, warna solid `#347A46` & `#E6BC48`) + tombol toggle `Lihat Tabel` untuk aksesibilitas dan pembacaan angka presisi.
   - *Penduduk Menurut Pekerjaan:* Grafik donat sederhana dengan legenda terstruktur di samping/bawah.
   - *Penduduk Menurut Pendidikan:* Grafik batang vertikal bersih.
   - *Distribusi per Dusun/Wilayah:* Tabel responsif lengkap dengan bar proporsi solid tipis (`height: 6px`, fill `#347A46`).
5. **Empty State:** Jika suatu dimensi belum memiliki data pada periode terpilih, tampilkan kotak informatif `"Data rincian [Dimensi] untuk periode ini belum tersedia"` — dilarang menampilkan grafik kosong bernilai nol.

---

## 5.5 Potensi Desa & UMKM (`/potensi/*`)

1. **Landing Potensi (`/potensi`):** Header dengan foto panorama desa + 4 kartu ringkasan cepat kategori (`Wisata & Budaya`, `UMKM & Produk Lokal`, `Pertanian & Peternakan`, `Produk Unggulan`) yang masing-masing menavigasi ke seksi atau subhalaman terkait.
2. **Direktori UMKM (`/potensi/umkm`):**
   - Filter pencarian nama usaha, kategori usaha, dan filter dusun.
   - Grid 3 kolom (Desktop) → 2 kolom (Tablet) → 1 kolom (Mobile).
   - Setiap kartu UMKM memuat: Foto produk/usaha (`4:3`), badge kategori + lokasi dusun, nama usaha, deskripsi singkat 2 baris, nama pemilik, tombol `Detail Usaha`, dan tombol `Hubungi` **hanya tampil bila `public_contact_consent = true`**.
3. **Detail UMKM (`/potensi/umkm/{slug}`):**
   - Profil usaha (foto/logo, kategori, dusun, deskripsi lengkap, tombol kontak bisnis eksternal terverifikasi) + Katalog Produk yang dimiliki UMKM tersebut (foto produk, kemasan, sertifikasi, label harga opsional beserta tanggal pembaruan harga).
4. **Wisata, Kebudayaan, Pertanian & Peternakan:**
   - Layout editorial bergantian (gambar besar + info pengelola/jam buka/lokasi untuk destinasi wisata; kartu angka agregat luas lahan & komoditas untuk pertanian/peternakan).

---

## 5.6 Galeri Foto & Video (`/galeri`, `/galeri/{slug}`, `/galeri/video`)

1. **Daftar Album Foto (`/galeri`):**
   - Tab utama: `Galeri Foto` | `Video Desa`.
   - Filter kategori dokumentasi + filter tahun.
   - Grid Album 3 kolom (Desktop) → 2 kolom (Tablet) → 1 kolom (Mobile) dengan rasio cover `4:3`, jumlah foto (`12 Foto`), tanggal kegiatan, dan judul album.
2. **Detail Album & Lightbox (`/galeri/{slug}`):**
   - Header album (judul, tanggal, lokasi, deskripsi singkat).
   - Grid foto proporsional (`object-cover`, tanpa pemotongan wajah aneh).
   - **Lightbox:** Latar gelap solid `#161A17` (`opacity: 0.96`, tanpa *blur*), foto ukuran penuh di tengah, tombol navigasi kiri/kanan (`48x48px`), indikator nomor (`3 / 24`), strip thumbnail di bawah (desktop), keterangan foto + lokasi + kredit, tombol tutup (`ESC`), serta dukungan *swipe* kiri/kanan di mobile.
3. **Video Desa (`/galeri/video`):**
   - 1 Video Unggulan di atas (pemutar embed `youtube-nocookie.com` rasio `16:9` + deskripsi di kanan) diikuti grid 3 kolom daftar video lainnya dengan badge durasi (`05:42`) di sudut bawah thumbnail.

---

## 5.7 Dokumen Publik (`/dokumen-publik`)

- Dirancang seperti **arsip resmi modern yang cepat dipindai**, bukan tumpukan kartu besar.
- **Filter Bar:** Pencarian judul/nomor dokumen + dropdown Kategori (`Perdes`, `RKPDes`, `Laporan`, `Pengumuman`, dll.) + dropdown Tahun.
- **Daftar Dokumen (Desktop: Tabel bersih / Mobile: Stacked List Card):**
  - Kolom: Ikon & Judul Dokumen (disertai nomor dokumen & deskripsi 1 baris), Kategori (badge netral), Tahun, Format & Ukuran (`PDF • 1,2 MB`), dan Tombol Aksi `Unduh` (mengakses endpoint terkontrol `/dokumen-publik/{slug}/unduh`).
- **Catatan Keamanan Visual:** Tampilkan catatan kecil di bawah judul halaman: *"Seluruh dokumen pada halaman ini telah melalui verifikasi klasifikasi informasi publik dan bebas dari data pribadi warga."*

---

## 5.8 Kontak Desa (`/kontak`)

- **Bagian Atas (4 Kartu/Kolom Informasi Sejajar):** Alamat Kantor, Telepon Resmi, Email Resmi, dan WhatsApp Layanan (tautan klik langsung).
- **Bagian Utama (2 Kolom 5+7 Desktop → 1 Kolom Mobile):**
  - Kiri: Panel **Jam Operasional Pelayanan** (tabel hari & jam lengkap dengan badge status `BUKA` / `ISTIRAHAT` / `TUTUP` menggunakan ikon + teks) + Panel **Media Sosial Resmi**.
  - Kanan: **Peta Lokasi Kantor Desa** (Leaflet interaktif) dilengkapi tombol `Buka di Google Maps / Petunjuk Arah`.
  - **Formulir Pesan (Kondisional — hanya tampil jika diaktifkan pada Subfase 1.1):** Ditempatkan dalam panel terpisah di bawah/samping dengan label jelas, penanda wajib `*`, penghitung karakter (`0/1000`), *checkbox* persetujuan privasi wajib, CAPTCHA, serta *alert* keberhasilan/galat yang eksplisit.

---

## 5.9 Ringkasan Panduan UI Admin Dashboard (Phase 1)

Admin Dashboard menggunakan **Design Tokens yang sama** (putih dominan `#FFFFFF`, latar area kerja `#F7F8F5`, aksen aktif `#347A46`, border `#E5E9E4`, nol gradasi) agar transisi visual konsisten dan nyaman dipakai berjam-jam oleh perangkat desa:

- **Layout:** *Fixed Left Sidebar* (`256px`, latar `#FFFFFF` berborder kanan `#E5E9E4`, pada mobile berubah jadi *drawer*) + *Top Utility Bar* (`60px`, breadcrumb + info akun/role + tombol `Lihat Website` + `Logout`) + *Content Canvas*.
- **Pola Halaman CRUD:** Header halaman + tombol aksi utama kanan atas → Bar filter/tab status (`Semua`, `Draft`, `Menunggu Review`, `Terbit`, `Arsip`) → Tabel data bersih dengan kolom status ber-badge (ikon + teks) dan tombol aksi kontekstual.
- **Wizard Impor Excel/CSV (5 Langkah Jelas):** Stepper horizontal di atas (`1. Pilih Dataset & Unduh Template` → `2. Unggah File` → `3. Mapping Kolom` → `4. Preview & Validasi Baris` → `5. Commit & Ringkasan`). Baris invalid disorot dengan latar `#FCECEB` + daftar pesan galat spesifik per nomor baris & kolom.

---

# 6. Blueprint UI/UX Pengembangan Lanjutan (Phase 2 & Phase 3)

> **Catatan Penerapan:** Halaman-halaman pada Bab 6 ini **tidak dimasukkan ke navigasi aktif Phase 1**. Seluruhnya dirancang menggunakan *design system* yang identik dan telah memperbaiki kelemahan wireframe Halaman 5 dan 6, sehingga langsung siap dieksekusi apabila Pemerintah Desa menyetujui Phase 2 atau Phase 3.

## 6.1 Phase 2 — Transparansi Anggaran, Pembangunan, & PPID (`/transparansi/*`)

Submenu terpisah dalam tab/route: `APBDes`, `Realisasi Anggaran`, `Program Pembangunan`, `Informasi PPID`.
- **APBDes & Realisasi:** Pemilih Tahun Anggaran → 4 Kartu Ringkasan (Pendapatan, Belanja, Pembiayaan, Surplus/Defisit) → Grafik batang/donat *flat solid* 5 Bidang Belanja + Tabel Realisasi (Anggaran, Realisasi, % Capaian dengan *progress bar* solid `#347A46`).
- **Program Pembangunan:** Daftar proyek lengkap dengan lokasi dusun, anggaran, sumber dana, status badge, dan kartu dokumentasi berdampingan **SEBELUM** (badge putih) dan **SESUDAH** (badge `#245A35` teks putih) — rasio gambar identik `16:10`.
- **PPID Online:** Alur 3 langkah singkat permohonan informasi sesuai UU KIP + tombol menuju formulir permohonan informasi publik.

## 6.2 Phase 3 — Pelayanan Masyarakat (Pemisahan Menjadi 5 Halaman Khusus)

Perbaikan utama dari wireframe Halaman 5: **tidak ada lagi satu halaman raksasa yang menumpuk seluruh layanan**. Navigasi dropdown `Pelayanan` mengarah ke 5 halaman fokus:

| No. | Halaman & Route | Struktur Layout & Aturan UX |
|---:|---|---|
| **1** | **Hub Informasi & Persyaratan Layanan** (`/pelayanan`) | Alur pengajuan 4 langkah ringkas di atas → Kotak pencarian layanan → Katalog Kartu Jenis Surat (judul, deskripsi, estimasi waktu, biaya `Gratis`, tombol `Lihat Syarat` membuka accordion/modal persyaratan, dan tombol langsung `Ajukan Surat Ini`). |
| **2** | **Pengajuan Surat Online** (`/pelayanan/pengajuan-surat`) | **Formulir Multi-Step Wizard (4 Langkah)** dalam kontainer fokus `max-w-[720px]` di tengah layar agar tidak melelahkan di mobile: (1) Pilih Jenis Surat & Cek Syarat, (2) Data Pemohon & Alamat dengan validasi NIK 16 digit + nomor WA, (3) Unggah Dokumen Pendukung (*drag & drop* / tombol pilih file maks 2 MB dengan pratinjau nama & ukuran file), (4) Tinjau Ulang, Centang Pernyataan Kebenaran Data, dan Layar Konfirmasi menampilkan **Nomor Registrasi (`REG-2026-XXXXXX`)** + tombol Salin & Unduh Bukti. |
| **3** | **Cek Status Pengajuan** (`/pelayanan/cek-status`) | Kontainer fokus `max-w-[640px]`: Input Nomor Registrasi + CAPTCHA + tombol `Cek Status` → Hasil menampilkan ringkasan surat (*nama pemohon disamarkan sebagian*), Status Badge besar, dan **Vertical Process Timeline** (Pengajuan Diterima → Verifikasi Dokumen → Penandatanganan → Siap Diambil → Selesai). Menyertakan *not-found state* yang membantu. |
| **4** | **Pengaduan Masyarakat** (`/pelayanan/pengaduan`) | Layout 2 kolom (Kiri 4 kol: jaminan kerahasiaan, SLA tindak lanjut 3 hari kerja, & tab cek tiket pengaduan; Kanan 8 kol: formulir kategori, judul, uraian, lokasi kejadian, unggah foto opsional, *toggle* `Kirim sebagai anonim`, dan layar sukses berisi **Nomor Tiket Pengaduan**). |
| **5** | **Informasi Bantuan Sosial** (`/pelayanan/bantuan-sosial`) | Tabel program bantuan aktif tahun berjalan (Nama Program, Sasaran, Jumlah KPM agregat, Jadwal Penyaluran, Status) + Panel syarat & mekanisme pengusulan DTKS. Bila fitur cek penerima diaktifkan pada Phase 3/4, wajib memakai CAPTCHA, *rate limit*, dan hasil **data masking** penuh (tanpa menampilkan NIK/alamat lengkap). |

---

# 7. Component Library & Matriks State Interaksi

Seluruh komponen menggunakan standar ukuran, spacing, dan state seragam di seluruh halaman:

## 7.1 Tombol (*Buttons*)

- **Tinggi minimum:** `40px` (Default Desktop), `44px` (Mobile / Touch-friendly), `48px` (Primary Form Submit).
- **Varian:**
  - **Primary:** Latar `#347A46`, teks `#FFFFFF`, hover `#2B663A`, active `#245A35`.
  - **Secondary / Outline:** Latar `#FFFFFF`, border `1px solid #347A46`, teks `#245A35`, hover latar `#EAF2E8`.
  - **Ghost / Text Link:** Latar transparan, teks `#347A46`, hover teks `#245A35` + underline.
  - **Danger (Admin):** Latar `#9B2226`, teks `#FFFFFF`, hover `#7D1B1E`.
- **States Wajib:**
  - `Focus-Visible`: `outline: 2px solid #245A35; outline-offset: 2px;` (wajib terlihat jelas saat navigasi tombol `Tab`).
  - `Disabled`: Latar `#E5E9E4`, teks `#68716B`, `cursor: not-allowed`, tanpa efek hover.
  - `Loading`: Menampilkan ikon spinner halus + teks aksi (`Menyimpan...`), tombol terkunci sementara agar tidak terjadi *double submit*.

## 7.2 Formulir (*Form Controls*)

- **Label:** Selalu berada **di atas input** (`margin-bottom: 6px`), font `14px` Medium `#252B27`, indikator wajib `*` berwarna `#9B2226`. Jangan pernah mengganti label dengan *placeholder*.
- **Input / Select / Textarea:** Tinggi minimal `44px`, latar `#FFFFFF`, border `1px solid #C8D1C6`, radius `4px`, padding horizontal `12px`, teks `16px` (mobile) / `15px` (desktop).
- **States:**
  - `Focus`: Border `#347A46`, ring `0 0 0 3px #EAF2E8`.
  - `Error`: Border `#9B2226`, latar `#FFFDFD`, pesan galat spesifik di bawah input (`13px`, teks `#9B2226` + ikon peringatan).
  - `Success / Valid`: Border `#347A46`, teks bantu hijau `#1F5E34` bila diperlukan.
  - `Helper Text`: Teks `12px`–`13px` `#68716B` tepat di bawah input untuk petunjuk format.

## 7.3 Kartu, Tabel, Badge, & Feedback States

- **Cards:** Latar `#FFFFFF`, border `1px solid #E5E9E4`, radius `8px`, padding `20px` (mobile `16px`). Rasio gambar konsisten (`16:9` berita utama, `4:3` UMKM/galeri, `3:4` potret perangkat desa).
- **Data Tables:** Header latar `#F7F8F5`, teks `12px` SemiBold uppercase `#68716B`, baris tinggi minimal `48px` dengan pembatas `1px solid #E5E9E4`, hover baris `#FAFBFA`.
- **Empty State Component:** Kotak berborder putus-putus `1px dashed #C8D1C6`, latar `#F7F8F5`, ikon garis `32px` `#68716B`, judul ringkas (`Belum ada pengumuman aktif`), deskripsi 1 baris, dan tombol kembali/reset filter bila relevan.
- **Skeleton Loading:** Kotak solid `#E5E9E4` dengan animasi denyut lembut (`opacity` `0.6`–`1.0`) — tanpa efek *shimmer* gradasi yang mencolok.

---

# 8. Panduan Responsive Mobile-First (`1440px` hingga `375px`)

Karena mayoritas warga desa mengakses portal via smartphone, berikut aturan adaptasi wajib yang diuji pada `1440px`, `1280px`, `768px`, `390px`, dan `375px`:

| Komponen | Desktop (`1280px–1440px`) | Tablet (`768px`) | Mobile (`375px–390px`) |
|---|---|---|---|
| **Top Bar & Header** | Top bar penuh + Header 2 lapis + Nav horizontal | Top bar ringkas + Header + Drawer menu | Top bar 1 baris + Sticky header `60px` (Logo + Cari + Hamburger) |
| **Hero Beranda** | Split 2 kolom (Teks kiri, Foto kanan) | Split proporsional atau bertumpuk lega | Foto `16:9` di atas, teks + 2 tombol *full-width* di bawah |
| **Statistik Ringkas** | 4 kolom dalam 1 baris pita | 2x2 grid | 2x2 grid dengan angka `24px` `tabular-nums` |
| **Berita Beranda** | 1 Berita Utama (7 kol) + 4 List (5 kol) | 1 Berita Utama penuh + 2x2 grid berita | 1 Berita Utama penuh + daftar vertikal ringkas |
| **Submenu Profil** | Sticky sidebar vertikal kiri (3 kol) | Horizontal scrollable tabs | Horizontal scrollable pill/tab strip (`overflow-x-auto`) |
| **Tabel (Wilayah/Dokumen)** | Tabel multi-kolom penuh | Tabel dengan wrapper scroll horizontal | **Stacked Data Cards** (setiap baris jadi kartu key-value rapi) atau tabel scroll berindikator |
| **Formulir & Wizard** | 2 kolom untuk pasangan field pendek | 1–2 kolom | **1 kolom penuh**, tombol submit *full-width* (`height: 48px`), input font `16px` |
| **Ornamen Botanical** | Tampil tipis (`opacity: 0.10`) di sudut ruang kosong | Tampil di sudut lega saja | **Disembunyikan (`hidden md:block`)** agar layar kecil tetap lapang |
| **Touch Target** | Min `36px–40px` | Min `44px` | **Wajib minimal `44x44px`** dengan jarak antar-tombol min `8px` |

**Larangan Mutlak Mobile:** Tidak boleh ada elemen yang menyebabkan *horizontal scroll* pada `body` (`overflow-x` pada halaman harus `0`).

---

# 9. Aksesibilitas (WCAG 2.1 Level AA)

1. **Kontras Minimum:** Seluruh teks isi minimal `4.5:1` dan teks besar/ikon UI minimal `3:1`. Kombinasi palet Bab 3.1 telah dihitung memenuhi standar ini.
2. **Hierarki Heading Ketat:** Hanya **satu `<h1>`** per halaman, diikuti `<h2>`, `<h3>`, `<h4>` secara berurutan tanpa melompati level.
3. **Navigasi Keyboard & Skip Link:** Sediakan tautan tersembunyi `Langsung ke Konten Utama` (*Skip to main content*) yang muncul saat tombol `Tab` pertama kali ditekan. Seluruh dropdown, tab, modal, dan lightbox dapat dioperasikan dengan `Tab`, `Enter`, `Space`, `Arrow Keys`, dan `Escape`.
4. **Independensi Warna:** Status (misal `PENTING`, `Terbit`, `Error`, `Tutup`) wajib selalu menggunakan **kombinasi warna + ikon + label teks**.
5. **Media & Teks Alternatif:** Setiap gambar konten wajib memiliki atribut `alt` deskriptif dari CMS (`media_assets.alt_text`). Ornamen *botanical* dekoratif wajib memakai `aria-hidden="true"`.
6. **Ramah Literasi Digital Beragam:** Gunakan kalimat pendek, bahasa Indonesia baku namun akrab (hindari jargon teknis), dan pesan galat yang memberitahu solusi perbaikan (misal: *"Ukuran berkas melebihi 2 MB. Silakan perkecil foto atau unggah berkas lain."*).

---

# 10. Panduan Handoff Frontend (Tailwind CSS + Blade + Alpine.js)

Berikut konfigurasi *design tokens* siap pakai untuk `tailwind.config.js` agar implementasi *frontend* 100% presisi terhadap dokumen `UIUX.md` ini:

```js
// tailwind.config.js — Design Tokens Desa Satria Mekar (Modern Rural Government)
export default {
  theme: {
    extend: {
      colors: {
        brand: {
          green: '#347A46',       // Primary Green
          'green-hover': '#2B663A',
          forest: '#245A35',      // Dark Green (Footer, Top Bar, Official Heading)
          'forest-deep': '#1D4A2B',
          mist: '#EAF2E8',        // Light Green Surface
          paddy: '#E6BC48',       // Rice Yellow Accent
          'paddy-soft': '#F8F2DE',// Soft Yellow Surface
        },
        surface: {
          DEFAULT: '#FFFFFF',
          alt: '#F7F8F5',
        },
        ink: {
          DEFAULT: '#252B27',     // Primary Text
          muted: '#68716B',       // Secondary Text
        },
        line: {
          DEFAULT: '#E5E9E4',     // Subtle Border & Divider
          strong: '#C8D1C6',      // Input Border
        },
        semantic: {
          'success-text': '#1F5E34',
          'success-bg': '#E8F4EC',
          'warning-text': '#7A5600',
          'warning-bg': '#FDF4DC',
          'danger-text': '#9B2226',
          'danger-bg': '#FCECEB',
          'info-text': '#1E4E79',
          'info-bg': '#EAF2F8',
        },
      },
      fontFamily: {
        heading: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
      maxWidth: {
        container: '1240px',
        editorial: '720px',
      },
      borderRadius: {
        sm: '4px',
        md: '6px',
        lg: '8px',
      },
      boxShadow: {
        'subtle': '0 2px 8px rgba(37, 43, 39, 0.05)',
        'popover': '0 12px 28px rgba(37, 43, 39, 0.10)',
      },
    },
  },
};
```

### Struktur Komponen Blade yang Direkomendasikan

```text
resources/views/
├── layouts/
│   ├── public.blade.php          # Top bar, Header, Sticky Nav, Mobile Drawer, Footer
│   └── admin.blade.php           # Sidebar, Top Utility Bar, Content Canvas
├── components/
│   ├── ui/                       # button, badge, alert, modal, pagination, empty-state, breadcrumb
│   ├── botanical/                # paddy-corner.blade.php, section-divider.blade.php, footer-silhouette.blade.php
│   ├── cards/                    # news-card, umkm-card, official-card, album-card, stat-card
│   └── forms/                    # input, select, textarea, file-upload, checkbox
└── pages/
    ├── home.blade.php
    ├── profil/                   # sejarah, geografis, visi-misi, pemerintahan, wilayah, peta
    ├── informasi/                # berita-index, berita-detail, pengumuman, agenda
    ├── statistik/                # index
    ├── potensi/                  # index, umkm-index, umkm-detail
    ├── galeri/                   # index, album-detail, video
    ├── dokumen/                  # index
    └── kontak.blade.php
```

---

**Akhir Dokumen — `UIUX.md` Website Resmi Pemerintah Desa Satria Mekar (Versi 1.0)**