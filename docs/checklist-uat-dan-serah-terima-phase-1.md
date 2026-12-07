# Checklist UAT & Berita Acara Serah Terima Website Desa Satria Mekar (Phase 1)

**Proyek:** Website Profil dan Informasi Publik Pemerintah Desa Satria Mekar  
**Acuan:** [prd-v1.3.md](prd-v1.3.md) (PRD v1.3) & [ui-ux-spec.md](ui-ux-spec.md)

---

## Petunjuk Penggunaan Checklist

Gunakan daftar uji ini bersama perwakilan Pemerintah Desa (Sekretaris Desa / Kasi Pelayanan / Operator Website / Operator Data) sebelum status proyek dinyatakan siap tayang (*Go-Live*). Isi kolom **Hasil** dengan **LULUS / PERBAIKAN** dan catat temuan bila ada.

---

## A. Verifikasi Website Publik (Akses Tanpa Login)

| Kode | Skenario Uji | Ekspektasi PRD v1.2 | Hasil | Catatan Temuan |
|---|---|---|---|---|
| UAT-PUB-01 | Buka seluruh halaman publik (`/`, `/profil/*`, `/informasi/*`, `/potensi`, `/potensi/umkm`, `/potensi/produk/*`, `/statistik`, `/galeri`, `/dokumen-publik`, `/kontak`, `/pencarian`, `/kebijakan-privasi`, `/sitemap`) tanpa login | Seluruh halaman dapat dibaca tanpa akun warga dan tanpa permintaan NIK/KK | | |
| UAT-PUB-02 | Tampilan responsif Desktop (`1440px`, `1280px`), Tablet (`768px`), & Mobile (`390px`, `375px`) | Tidak ada *horizontal overflow*, teks terbaca jelas, tabel statistik/dokumen nyaman digulir, dan tombol menu mengambang kanan bawah + drawer geser kanan tampil rapi di mobile tanpa pencarian ganda | | |
| UAT-PUB-03 | Empty state & angka kosong | Bagian yang belum memiliki data menampilkan pesan informatif *"Belum tersedia"* / *"Informasi belum tersedia"*, **bukan** angka nol palsu | | |
| UAT-PUB-04 | Pengujian konten terbit vs draf/kedaluwarsa | Berita `draft`, `pending_review`, jadwal terbit masa depan, serta pengumuman lewat tanggal berakhir **tidak tampil** di beranda maupun daftar publik | | |
| UAT-PUB-05 | Statistik agregat & histori periode | Menampilkan periode, sumber resmi, tanggal pembaruan, ganti periode tetap menjaga snapshot lama, & sel kecil (< 5) disembunyikan/digabung | | |
| UAT-PUB-06 | Direktori UMKM, detail produk, & persetujuan kontak | Nomor WA/telepon usaha **hanya muncul** apabila `public_contact_consent = true`; tidak ada keranjang belanja atau pembayaran online | | |
| UAT-PUB-07 | Filter berita tahun/kategori & pencarian lintas modul | Pencarian (`/pencarian`) & filter berita (`/informasi/berita`) bekerja pada konten publik saja; konten privat/draft tidak muncul | | |
| UAT-PUB-08 | Saklar modul opsional di luar Phase 1 (`/admin/pengaturan`) | Menonaktifkan `module_development_enabled`, `module_apbdes_enabled`, atau `module_service_guide_enabled` menyembunyikan menu & mengembalikan `404` di publik tanpa menghapus data admin | | |
| UAT-PUB-09 | Transparansi APBDes & Realisasi Pembangunan (`/pembangunan-desa/anggaran`, `/pembangunan-desa/realisasi`) | Grafik/tabel APBDes menampilkan tahun anggaran aktif, deviasi serapan, dan halaman detail progres kegiatan pembangunan tampil rapi tanpa error | | |
| UAT-PUB-10 | Panduan Layanan Surat & Portal PPID (`/layanan-warga`, `/ppid`) | Persyaratan berkas, alur loket, estimasi waktu & klasifikasi PPID tampil lengkap tanpa meminta/menyimpan NIK warga | | |

---

## B. Verifikasi Admin Dashboard, Workflow, & RBAC Backend

| Kode | Skenario Uji | Ekspektasi PRD v1.2 | Hasil | Catatan Temuan |
|---|---|---|---|---|
| UAT-ADM-01 | Akses `/admin` tanpa login & login akun nonaktif | Tanpa login diarahkan ke `/admin/login`; akun `is_active = false` ditolak login; login sukses tercatat di `/admin/audit-log` | | |
| UAT-ADM-02 | Pemisahan hak akses (*RBAC Backend Enforcement*) | `Admin Desa` / `Operator Data` ditolak dengan HTTP **403** saat mencoba endpoint `publish`/`review` atau manajemen akun/role (`Super Admin` only) | | |
| UAT-ADM-03 | Alur Review Konten | `Admin Desa` membuat draf → mengajukan review (`pending_review`) → `Editor` menyetujui (`published`) atau mengembalikan dengan catatan (`rejected`) | | |
| UAT-ADM-04 | Sanitasi XSS pada konten editorial | Tag `<script>` atau atribut `onerror` yang dimasukkan pada sambutan/berita terhapus otomatis saat disimpan/dirender | | |
| UAT-ADM-05 | Pengelolaan profil, jam operasional, & GeoJSON peta | Perubahan nama kantor, kontak, atau koordinat di `/admin/profil` langsung memperbarui beranda & halaman `/kontak`; GeoJSON tidak valid ditolak | | |
| UAT-ADM-06 | Jejak Audit Log | Login, perubahan profil/pengaturan, review konten, upload dokumen, & commit impor tercatat pada `/admin/audit-log` (tidak bisa diedit/dihapus) | | |
| UAT-ADM-07 | Review RBAC modul lanjutan (`APBDes`, `Realisasi Pembangunan`, `Layanan & PPID`) | `Admin Desa` / `Operator Data` hanya dapat menyusun draf/mengajukan review; penerbitan (`Published`) wajib oleh `Editor` atau `Super Admin` | | |

---

## C. Verifikasi Impor Excel / CSV (`/admin/impor`)

| Kode | Skenario Uji | Ekspektasi PRD v1.2 | Hasil | Catatan Temuan |
|---|---|---|---|---|
| UAT-IMP-01 | Unduh template resmi `.xlsx` & `.csv` | Ketujuh template dataset dapat diunduh; formula injection (`=`, `+`, `-`, `@`) ter-escape aman | | |
| UAT-IMP-02 | Penolakan file terlarang & ekstensi tidak sah | File dengan kolom `nik`/`no_kk`/`dtks` atau ekstensi `.xlsm`/`.exe` ditolak dengan pesan error spesifik | | |
| UAT-IMP-03 | Mapping kolom fleksibel & Preview | Kolom sumber dengan nama berbeda dapat dipetakan ulang; layar preview memperlihatkan jumlah baris valid, invalid, duplikat, dan dampak perubahan | | |
| UAT-IMP-04 | Commit transaksi & status review | Commit berhasil mencatat batch di riwayat impor + Audit Log; dataset publik masuk sebagai `pending_review` tanpa menimpa snapshot periode lama | | |
| UAT-IMP-05 | Rollback batch terkendali | Pembatalan batch impor oleh role berwenang membersihkan baris hasil batch tersebut dan tercatat di Audit Log | | |

---

## D. Verifikasi Keamanan, Private Storage, SEO, & Backup/Restore

| Kode | Skenario Uji | Ekspektasi PRD v1.2 | Hasil | Catatan Temuan |
|---|---|---|---|---|
| UAT-SEC-01 | Isolasi `private storage` dokumen & staging impor | Berkas di `storage/app/private` tidak bisa diakses langsung via URL tebakan; dokumen privat/draft mengembalikan `404` saat diunduh publik | | |
| UAT-SEC-02 | SEO, `robots.txt`, & `sitemap.xml` | Halaman admin & preview membawa header `X-Robots-Tag: noindex, nofollow`; `/sitemap.xml` memuat URL publik aktif saja | | |
| UAT-SEC-03 | Header Keamanan HTTP & Audit Kesiapan Produksi | Respons publik/admin membawa CSP `nonce` tanpa `'unsafe-inline'` di `script-src`, `Cross-Origin-Opener-Policy: same-origin`, `Permissions-Policy`; perintah `php artisan portal:security-check --strict` seluruh cek **PASS** | | |
| UAT-OPS-01 | Konfigurasi Production & HTTPS | `APP_ENV=production`, `APP_DEBUG=false`, `HTTPS` aktif, `SESSION_SECURE_COOKIE=true`, & seluruh data contoh sudah diganti/diverifikasi Pemdes | | |
| UAT-OPS-02 | Eksekusi Backup, Jadwal Cron & **Restore Drill** | `php artisan schedule:list` menampilkan `portal:backup --retention=14` (`02:30 WIB`), `portal:backup` menghasilkan arsip `.zip` + `manifest.json` + checksum SHA-256, dan `php artisan portal:restore <file> --verify-only` lulus tanpa error | | |
| UAT-OPS-03 | Pelatihan Perangkat Desa & Penyerahan Panduan | Perangkat desa memahami pengelolaan konten, persetujuan publikasi kontak/foto, & alur impor menggunakan `docs/panduan-admin-dan-impor-phase-1.md` | | |

---

## E. Berita Acara Uji Penerimaan & Serah Terima (Diisi Saat Go-Live)

- **Tanggal Pelaksanaan UAT:** `____ / ____ / 202__`
- **Versi / Commit Aplikasi:** `__________________________`
- **Hasil Restore Drill Terakhir:** Tanggal `____/____/202__` | Nama Arsip: `____________________` | Status: `[ ] LULUS`
- **Ringkasan Temuan Kritis:** `[ ] Nihil` / `[ ] Terlampir dan telah diselesaikan`

| Pihak | Nama Lengkap | Jabatan | Tanda Tangan |
|---|---|---|---|
| **Pemerintah Desa Satria Mekar (1)** | | Kepala Desa / Sekretaris Desa | |
| **Pemerintah Desa Satria Mekar (2)** | | Pengelola / Operator Website | |
| **Tim Pengembang / Pelaksana** | | Developer / Penanggung Jawab Teknis | |
