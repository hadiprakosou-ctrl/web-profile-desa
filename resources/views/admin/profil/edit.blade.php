@extends('layouts.admin')

@section('page_title', 'Identitas & Profil Pemerintah Desa')

@section('content')
@if($errors->any())
    <div class="mb-6 rounded-md border border-semantic-danger-border bg-semantic-danger-bg p-4 text-sm text-semantic-danger-text" role="alert">
        <p class="font-semibold">Perubahan belum tersimpan. Periksa hal berikut:</p>
        <ul class="mt-2 list-inside list-disc">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@if(session('success'))
    <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
@endif

<form action="{{ route('admin.profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    <section class="rounded-lg border border-line bg-white p-6 space-y-5">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Identitas Administratif Desa</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-forms.input name="village_name" label="Nama Desa" :value="$profile->village_name" required />
            <x-forms.input name="official_name" label="Nama Resmi Instansi" :value="$profile->official_name" required />
            <x-forms.input name="subdistrict_name" label="Kecamatan" :value="$profile->subdistrict_name" required />
            <x-forms.input name="regency_name" label="Kabupaten" :value="$profile->regency_name" required />
            <x-forms.input name="province_name" label="Provinsi" :value="$profile->province_name" required />
            <x-forms.input name="postal_code" label="Kode Pos" :value="$profile->postal_code" />
        </div>
        <x-forms.textarea name="address" label="Alamat Kantor Desa" :value="$profile->address" rows="3" />
    </section>

    <section class="rounded-lg border border-line bg-white p-6 space-y-5">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Kontak, Jam Layanan, &amp; Koordinat Peta</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-forms.input name="phone" label="Telepon Resmi" :value="$profile->phone" />
            <x-forms.input name="email" label="Email Resmi" type="email" :value="$profile->email" />
            <x-forms.input name="whatsapp" label="WhatsApp Layanan" :value="$profile->whatsapp" />
            <x-forms.input name="latitude" label="Latitude Kantor Desa" :value="$profile->latitude" helper="Contoh: -6.1975123" />
            <x-forms.input name="longitude" label="Longitude Kantor Desa" :value="$profile->longitude" helper="Contoh: 107.0712345" />
            <x-forms.input name="area_km2" label="Luas Wilayah (km²)" :value="$profile->area_km2" />
        </div>

        <x-forms.textarea
            name="operational_hours_text"
            label="Jam Operasional Pelayanan (satu baris per jadwal)"
            :value="implode(PHP_EOL, $profile->operational_hours_json ?? [])"
            rows="3"
            helper="Contoh: Senin s.d. Kamis, 08.00 s.d. 15.00 WIB"
        />

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <x-forms.input name="social_instagram" label="Tautan Instagram" type="url" :value="$profile->social_links_json['instagram'] ?? null" />
            <x-forms.input name="social_facebook" label="Tautan Facebook" type="url" :value="$profile->social_links_json['facebook'] ?? null" />
            <x-forms.input name="social_youtube" label="Tautan YouTube" type="url" :value="$profile->social_links_json['youtube'] ?? null" />
        </div>
    </section>

    <section class="rounded-lg border border-line bg-white p-6 space-y-5">
        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Logo &amp; Foto Lanskap Hero Beranda</h2>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <label for="field_logo" class="mb-1.5 block text-sm font-medium text-ink">Logo Resmi Desa (PNG/JPG/WebP, maks 2 MB)</label>
                <p class="mb-2 text-xs text-ink-muted">Pilih file logo, lalu tekan tombol <strong>Simpan Perubahan Profil Desa</strong> di bagian bawah halaman.</p>
                <img
                    id="preview_logo"
                    src="{{ $profile->logoMedia?->publicUrl() ?? '' }}"
                    alt="Logo saat ini"
                    class="mb-3 h-16 w-16 rounded border border-line object-contain p-1 {{ $profile->logoMedia?->publicUrl() ? '' : 'hidden' }}"
                >
                <input id="field_logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2 file:text-sm file:font-medium">
                <p id="status_logo" class="mt-1.5 text-xs text-ink-muted"></p>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="field_hero" class="mb-1.5 block text-sm font-medium text-ink">Foto Lanskap Hero Beranda (maksimal 2 MB hingga 4 MB sesuai batas PHP)</label>
                    <img
                        id="preview_hero"
                        src="{{ $profile->heroMedia?->publicUrl() ?? '' }}"
                        alt="Hero saat ini"
                        class="mb-3 h-24 w-40 rounded border border-line object-cover {{ $profile->heroMedia?->publicUrl() ? '' : 'hidden' }}"
                    >
                    <input id="field_hero" type="file" name="hero_image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2 file:text-sm file:font-medium">
                    <p id="status_hero" class="mt-1.5 text-xs text-ink-muted"></p>
                </div>
                <x-forms.input name="hero_caption" label="Caption Foto Lanskap" :value="$profile->heroMedia?->caption" />
            </div>
        </div>

        <div class="border-t border-line pt-4">
            <label class="flex items-center gap-2.5 text-sm font-medium text-ink cursor-pointer">
                <input type="checkbox" name="module_contact_form_enabled" value="1" {{ old('module_contact_form_enabled', $contactFormEnabled) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green focus:ring-brand-green">
                <span>Aktifkan Formulir Pesan Umum di Halaman Kontak Publik (memerlukan konfigurasi Turnstile)</span>
            </label>
        </div>
    </section>

    <div class="flex justify-end">
        <x-ui.button type="submit" variant="primary" size="lg">Simpan Perubahan Profil Desa</x-ui.button>
    </div>
</form>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', () => {
    const bindImagePreview = (inputId, previewId, statusId, maxMb) => {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        const status = document.getElementById(statusId);
        if (!input || !preview || !status) return;

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) {
                status.textContent = '';
                return;
            }

            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            if (file.size > maxMb * 1024 * 1024) {
                status.textContent = `File "${file.name}" (${sizeMb} MB) melebihi batas ${maxMb} MB. Perkecil ukuran file sebelum menyimpan.`;
                status.className = 'mt-1.5 text-xs font-medium text-semantic-danger-text';
            } else {
                status.textContent = `Siap diunggah: "${file.name}" (${sizeMb} MB). Klik "Simpan Perubahan Profil Desa" di bawah.`;
                status.className = 'mt-1.5 text-xs font-medium text-brand-forest';
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                if (typeof e.target?.result === 'string') {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                }
            };
            reader.readAsDataURL(file);
        });
    };

    bindImagePreview('field_logo', 'preview_logo', 'status_logo', 2);
    bindImagePreview('field_hero', 'preview_hero', 'status_hero', 2);
});
</script>
@endpush
