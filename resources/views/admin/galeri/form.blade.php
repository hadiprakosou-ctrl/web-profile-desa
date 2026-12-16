@extends('layouts.admin')

@section('page_title', $album->exists ? 'Kelola Album: '.$album->title : 'Buat Album Galeri Baru')
@section('back_url', route('admin.galeri.index'))
@section('back_label', 'Daftar Galeri')
@section('back_short_label', 'Galeri')

@section('content')
<div class="space-y-8">
    <form action="{{ $album->exists ? route('admin.galeri.update', $album) : route('admin.galeri.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
        @csrf
        @if($album->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-forms.input name="title" label="Judul Album" :value="$album->title" required />
            <x-forms.input name="category" label="Kategori Dokumentasi" :value="$album->category" helper="Contoh: Musyawarah Desa, Kesehatan, Kerja Bakti" />
            <x-forms.input name="event_date" label="Tanggal Kegiatan" type="date" :value="$album->event_date?->format('Y-m-d')" />
            <x-forms.input name="location" label="Lokasi Kegiatan" :value="$album->location" />
        </div>

        <x-forms.textarea name="description" label="Deskripsi Singkat Album" :value="$album->description" rows="3" />

        <div>
            <label for="album_cover" class="mb-1.5 block text-sm font-medium text-ink">Cover Album (Opsional, maks 4 MB)</label>
            <input id="album_cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
            <a href="{{ route('admin.galeri.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Album</x-ui.button>
            </div>
        </div>
    </form>

    @if($album->exists)
        <section class="rounded-lg border border-line bg-white p-6 space-y-5">
            <h2 class="font-heading text-base font-bold text-ink border-b border-line pb-3">Daftar Foto dalam Album</h2>

            <form action="{{ route('admin.galeri.items.store', $album) }}" method="POST" enctype="multipart/form-data" class="rounded-md border border-line bg-surface-alt p-4 space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="item_photo" class="mb-1.5 block text-sm font-medium text-ink">Pilih Foto (JPG/PNG/WebP, maks 4 MB) <span class="text-semantic-danger-text">*</span></label>
                        <input id="item_photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" required class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-white file:px-3 file:py-2">
                    </div>
                    <x-forms.input name="alt_text" label="Teks Alternatif Foto (Alt Text)" required helper="Jelaskan isi foto untuk pembaca layar" />
                    <x-forms.input name="caption" label="Keterangan / Caption Foto" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-forms.input name="photographer_credit" label="Kredit Fotografer" />
                        <x-forms.input name="sort_order" label="Urutan" type="number" value="0" required />
                    </div>
                </div>
                <x-ui.button type="submit" variant="secondary">Unggah Foto ke Album</x-ui.button>
            </form>

            @if($album->items->isNotEmpty())
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                    @foreach($album->items as $item)
                        <div class="overflow-hidden rounded-lg border border-line bg-white flex flex-col">
                            @if($item->mediaAsset?->publicUrl())
                                <img src="{{ $item->mediaAsset->publicUrl() }}" alt="{{ $item->alt_text }}" class="aspect-[4/3] w-full object-cover">
                            @endif
                            <div class="p-3 flex flex-1 flex-col gap-2 text-xs">
                                <p class="font-medium text-ink line-clamp-2">{{ $item->caption ?: $item->alt_text }}</p>
                                <form action="{{ route('admin.galeri.items.destroy', [$album, $item]) }}" method="POST" class="mt-auto">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm" class="w-full">Hapus</x-ui.button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
