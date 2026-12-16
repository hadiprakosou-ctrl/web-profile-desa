@extends('layouts.admin')

@section('page_title', $business->exists ? 'Kelola UMKM: '.$business->business_name : 'Tambah Profil UMKM')
@section('back_url', route('admin.umkm.index'))
@section('back_label', 'Direktori UMKM')
@section('back_short_label', 'UMKM')

@section('content')
<div class="space-y-8">
    <form action="{{ $business->exists ? route('admin.umkm.update', $business) : route('admin.umkm.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @if($business->exists) @method('PUT') @endif

        <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Informasi Usaha &amp; Persetujuan Kontak</h2>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-forms.input name="business_name" label="Nama Usaha / UMKM" :value="$business->business_name" required />
            <x-forms.input name="business_code" label="Kode Usaha (Opsional)" :value="$business->business_code" />
            <x-forms.select name="category_id" label="Kategori Usaha" required>
                <option value="">-- Pilih Kategori --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $business->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.select name="administrative_unit_id" label="Lokasi Wilayah (Dusun/RW)" required>
                <option value="">-- Pilih Wilayah --</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}" @selected(old('administrative_unit_id', $business->administrative_unit_id) == $unit->id)>{{ $unit->unit_name }} ({{ $unit->unit_code }})</option>
                @endforeach
            </x-forms.select>
            <x-forms.input name="owner_display_name" label="Nama Pemilik (Tampilan Publik)" :value="$business->owner_display_name" required />
            <x-forms.input name="public_phone" label="Nomor WhatsApp / Telepon Bisnis" :value="$business->public_phone" />
        </div>

        <x-forms.textarea name="description" label="Deskripsi Singkat Usaha" :value="$business->description" rows="4" />

        <div class="rounded-md border border-line bg-surface-alt p-4 space-y-3">
            <label class="flex items-center gap-2.5 text-sm font-medium text-ink cursor-pointer">
                <input type="checkbox" name="public_contact_consent" value="1" {{ old('public_contact_consent', $business->public_contact_consent) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Pemilik usaha menyetujui kontak bisnis ditampilkan di website publik</span>
            </label>
            <x-forms.input name="consent_note" label="Catatan / Bukti Persetujuan Kontak (Wajib jika izin dicentang)" :value="$business->consent_note" />
        </div>

        <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $business->is_featured) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Sorotan Unggulan di Beranda</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $business->is_active ?? true) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
                <span>Usaha Aktif</span>
            </label>
        </div>

        <div>
            <label for="field_cover" class="mb-1.5 block text-sm font-medium text-ink">Foto / Logo Usaha (Rasio 4:3, maks 4 MB)</label>
            <input id="field_cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
            <a href="{{ route('admin.umkm.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
                @can('umkm.publish')
                    <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan UMKM</x-ui.button>
                @endcan
            </div>
        </div>
    </form>

    @if($business->exists)
        <section class="rounded-lg border border-line bg-white p-6 space-y-5">
            <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Katalog Produk Lokal</h2>

            <form action="{{ route('admin.umkm.produk.store', $business) }}" method="POST" enctype="multipart/form-data" class="rounded-md border border-line bg-surface-alt p-4 space-y-4">
                @csrf
                <input type="hidden" name="business_id" value="{{ $business->id }}">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-forms.input name="product_name" label="Nama Produk" required />
                    <x-forms.input name="packaging_info" label="Kemasan / Ukuran" />
                    <x-forms.input name="certification_note" label="Sertifikasi (PIRT/Halal)" />
                    <x-forms.input name="price_label" label="Label Harga (Misal: Rp 15.000)" />
                    <x-forms.select name="status" label="Status" required>
                        @can('umkm.publish')
                            <option value="published">Terbit</option>
                        @endcan
                        <option value="pending_review">Ajukan Review</option>
                        <option value="draft">Draft</option>
                    </x-forms.select>
                    <div class="flex items-end pb-2">
                        <label class="flex items-center gap-2 text-sm text-ink cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" class="h-4 w-4 rounded border-line-strong text-brand-green">
                            <span>Produk Unggulan</span>
                        </label>
                    </div>
                </div>
                <x-forms.textarea name="description" label="Deskripsi Produk" rows="2" />
                <div>
                    <label for="prod_img" class="mb-1 block text-xs font-medium text-ink">Foto Produk (Opsional)</label>
                    <input id="prod_img" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs">
                </div>
                <x-ui.button type="submit" variant="secondary">Tambah Produk</x-ui.button>
            </form>

            @if($business->products->isNotEmpty())
                <div class="divide-y divide-line">
                    @foreach($business->products as $product)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <div>
                                <p class="font-semibold text-ink">{{ $product->product_name }}</p>
                                <p class="text-xs text-ink-muted">
                                    {{ $product->price_label ?: 'Harga tidak dicantumkan' }}
                                    @if($product->certification_note) &bull; {{ $product->certification_note }} @endif
                                </p>
                            </div>
                            <form action="{{ route('admin.umkm.produk.destroy', [$business, $product]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
