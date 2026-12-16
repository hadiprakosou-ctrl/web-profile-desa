@extends('layouts.admin')

@section('page_title', 'Pengaturan Global Website')

@section('content')
<form action="{{ route('admin.pengaturan.update') }}" method="POST" class="max-w-2xl rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @method('PUT')

    <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Saklar Modul Publik Phase 1</h2>

    <div class="space-y-3">
        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_contact_form_enabled" value="1" {{ old('module_contact_form_enabled', $settings['module_contact_form_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Formulir Pesan Kontak Umum</strong>
                <span class="block text-xs text-ink-muted">Membutuhkan TURNSTILE_SITE_KEY dan TURNSTILE_SECRET_KEY pada konfigurasi server. Tanpa kunci, form tetap nonaktif.</span>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_map_enabled" value="1" {{ old('module_map_enabled', $settings['module_map_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Peta Interaktif Kantor Desa (Leaflet / OSM)</strong>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_search_enabled" value="1" {{ old('module_search_enabled', $settings['module_search_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Pencarian Konten Publik Lintas Modul</strong>
            </span>
        </label>
    </div>

    <div class="border-t border-line pt-4 space-y-3">
        <div>
            <h3 class="font-heading text-sm font-bold text-ink">Modul Tambahan di Luar Ruang Lingkup Inti Phase 1</h3>
            <p class="mt-0.5 text-xs text-ink-muted">Sesuai PRD Bab 2.2, modul berikut dinonaktifkan secara default pada rilis Phase 1 inti dan baru ditampilkan di menu publik setelah mendapat persetujuan Pemerintah Desa (data internal tetap tersimpan aman).</p>
        </div>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_development_enabled" value="1" {{ old('module_development_enabled', $settings['module_development_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Portal Pembangunan &amp; Perencanaan Desa</strong>
                <span class="block text-xs text-ink-muted">Menampilkan halaman publik <code>/pembangunan-desa</code> serta blok Pembangunan di beranda.</span>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_apbdes_enabled" value="1" {{ old('module_apbdes_enabled', $settings['module_apbdes_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Modul Transparansi Penggunaan Anggaran (APBDes)</strong>
                <span class="block text-xs text-ink-muted">Menampilkan halaman publik <code>/pembangunan-desa/anggaran</code>. Nonaktifkan sementara bila data Perdes APBDes resmi belum siap dipublikasikan.</span>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_service_guide_enabled" value="1" {{ old('module_service_guide_enabled', $settings['module_service_guide_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Panduan Layanan Surat &amp; Portal PPID (Tanpa NIK)</strong>
                <span class="block text-xs text-ink-muted">Menampilkan panduan syarat mengurus surat warga (<code>/layanan-warga</code>) dan Daftar Informasi Publik PPID (<code>/ppid</code>).</span>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_letter_submission_enabled" value="1" {{ old('module_letter_submission_enabled', $settings['module_letter_submission_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Layanan Pengajuan Surat Online (12 Jenis Surat)</strong>
                <span class="block text-xs text-ink-muted">Menampilkan menu <strong>Pelayanan Masyarakat &rarr; Pengajuan Surat Online</strong> (<code>/pelayanan/pengajuan-surat</code>) tanpa pelacakan publik.</span>
            </span>
        </label>

        <label class="flex items-start gap-2.5 text-sm text-ink cursor-pointer">
            <input type="checkbox" name="module_complaints_enabled" value="1" {{ old('module_complaints_enabled', $settings['module_complaints_enabled']) ? 'checked' : '' }} class="mt-0.5 h-4 w-4 rounded border-line-strong text-brand-green">
            <span>
                <strong>Aktifkan Layanan Pengaduan &amp; Aspirasi Masyarakat</strong>
                <span class="block text-xs text-ink-muted">Menampilkan halaman publik <code>/pelayanan/pengaduan</code> untuk penyampaian aduan warga dan ringkasan tindak lanjut teranonim.</span>
            </span>
        </label>
    </div>

    <x-forms.input name="footer_copyright_year" label="Tahun Hak Cipta Footer" type="number" :value="$settings['footer_copyright_year']" required />

    <div>
        <label for="field_geojson" class="mb-1.5 block text-sm font-medium text-ink">
            GeoJSON Batas Lingkup Wilayah Desa (Opsional)
        </label>
        <p class="mb-2 text-xs text-ink-muted">
            Kosongkan untuk memakai batas wilayah administrasi Desa Satriamekar (kode Kemendagri <code>32.16.05.2003</code>). Jika memiliki file pembaruan resmi (<code>.geojson</code> dari Bappeda/BIG), tempelkan isi JSON di sini.
        </p>
        <textarea id="field_geojson"
                  name="village_boundary_geojson"
                  rows="5"
                  placeholder='{"type":"FeatureCollection","features":[...]}'
                  class="w-full rounded border border-line-strong bg-white px-3 py-2 font-mono text-xs text-ink focus:border-brand-green focus:outline-none focus:ring-3 focus:ring-brand-mist">{{ old('village_boundary_geojson', $settings['village_boundary_geojson'] ?? '') }}</textarea>
        @error('village_boundary_geojson')
            <p class="mt-1 text-[13px] text-semantic-danger-text">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex justify-end border-t border-line pt-4">
        <x-ui.button type="submit" variant="primary">Simpan Pengaturan</x-ui.button>
    </div>
</form>
@endsection
