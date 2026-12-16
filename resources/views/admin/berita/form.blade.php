@extends('layouts.admin')

@section('page_title', $post->exists ? 'Edit Berita Desa' : 'Tulis Berita Baru')
@section('back_url', route('admin.berita.index'))
@section('back_label', 'Daftar Berita')
@section('back_short_label', 'Berita')

@section('content')
<form action="{{ $post->exists ? route('admin.berita.update', $post) : route('admin.berita.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($post->exists) @method('PUT') @endif

    @if($post->rejection_note)
        <x-ui.alert tone="danger" title="Catatan Revisi dari Pemeriksa">
            {{ $post->rejection_note }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Berita" :value="$post->title" required />
        <x-forms.select name="category_id" label="Kategori Berita" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $post->category_id) == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </x-forms.select>
        <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$post->slug" helper="Huruf kecil & tanda hubung, kosongkan untuk otomatis" />
        <x-forms.input name="published_at" label="Jadwal / Tanggal Terbit" type="datetime-local" :value="$post->published_at?->format('Y-m-d\TH:i')" />
    </div>

    <x-forms.textarea name="excerpt" label="Ringkasan Berita (Opsional, maks 500 karakter)" :value="$post->excerpt" rows="2" />
    <x-forms.textarea name="body" label="Isi Lengkap Berita (HTML aman disanitasi HTMLPurifier saat simpan)" :value="$post->body" rows="12" required />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="field_thumbnail" class="mb-1.5 block text-sm font-medium text-ink">Foto Utama / Thumbnail (Rasio 16:9 disarankan, maks 4 MB)</label>
            @if($post->thumbnailMedia?->publicUrl())
                <img src="{{ $post->thumbnailMedia->publicUrl() }}" alt="Thumbnail" class="mb-2 h-24 w-40 rounded border border-line object-cover">
            @endif
            <input id="field_thumbnail" type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
        </div>
        <x-forms.input name="thumbnail_alt" label="Teks Alternatif Thumbnail (Alt Text)" :value="$post->thumbnailMedia?->alt_text" />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 border-t border-line pt-4">
        <x-forms.input name="meta_title" label="Meta Title SEO (Opsional)" :value="$post->meta_title" />
        <x-forms.input name="meta_description" label="Meta Description SEO (Opsional)" :value="$post->meta_description" />
    </div>

    <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $post->is_featured) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
        <span>Jadikan Berita Sorotan / Utama di Beranda</span>
    </label>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.berita.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
            @can('news.publish')
                <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Langsung</x-ui.button>
                @if($post->exists)
                    <x-ui.button type="submit" name="workflow_action" value="archived" variant="neutral">Arsipkan</x-ui.button>
                @endif
            @endcan
        </div>
    </div>
</form>
@endsection
