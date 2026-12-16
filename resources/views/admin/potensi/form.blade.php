@extends('layouts.admin')

@section('page_title', $potential->exists ? 'Edit Potensi Desa' : 'Tambah Potensi Desa')
@section('back_url', route('admin.potensi.index'))
@section('back_label', 'Potensi Desa')
@section('back_short_label', 'Potensi')

@section('content')
<form action="{{ $potential->exists ? route('admin.potensi.update', $potential) : route('admin.potensi.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($potential->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Potensi" :value="$potential->title" required />
        <x-forms.select name="category_id" label="Kategori Potensi" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $potential->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </x-forms.select>
        <x-forms.input name="location" label="Lokasi Spesifik" :value="$potential->location" />
        <x-forms.select name="administrative_unit_id" label="Wilayah Dusun/RW (Opsional)">
            <option value="">-- Umum --</option>
            @foreach($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('administrative_unit_id', $potential->administrative_unit_id) == $unit->id)>{{ $unit->unit_name }}</option>
            @endforeach
        </x-forms.select>
    </div>

    <x-forms.textarea name="description" label="Deskripsi Potensi" :value="$potential->description" rows="6" required />
    <x-forms.input name="source_note" label="Catatan Sumber Data" :value="$potential->source_note" required />

    <div>
        <label for="field_cover" class="mb-1.5 block text-sm font-medium text-ink">Foto Utama (Opsional)</label>
        <input id="field_cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
    </div>

    <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $potential->is_featured) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
        <span>Tampilkan sebagai Sorotan Unggulan di Beranda</span>
    </label>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.potensi.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan</x-ui.button>
        </div>
    </div>
</form>
@endsection
