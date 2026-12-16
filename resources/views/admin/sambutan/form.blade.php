@extends('layouts.admin')

@section('page_title', $greeting->exists ? 'Edit Sambutan Kepala Desa' : 'Buat Sambutan Kepala Desa')
@section('back_url', route('admin.sambutan.index'))
@section('back_label', 'Sambutan Kades')
@section('back_short_label', 'Sambutan')

@section('content')
<form action="{{ $greeting->exists ? route('admin.sambutan.update', $greeting) : route('admin.sambutan.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($greeting->exists) @method('PUT') @endif

    @if($greeting->rejection_note)
        <x-ui.alert tone="danger" title="Catatan Revisi Sebelumnya">
            {{ $greeting->rejection_note }}
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="speaker_name" label="Nama Lengkap Penyampai" :value="$greeting->speaker_name" required />
        <x-forms.input name="speaker_title" label="Jabatan" :value="$greeting->speaker_title ?: 'Kepala Desa Satriamekar'" required />
        <x-forms.input name="term_label" label="Label Periode Jabatan" :value="$greeting->term_label" helper="Contoh: Periode 2026 s.d. 2034" />
        <x-forms.select name="village_official_id" label="Tautkan ke Data Perangkat (Opsional)">
            <option value="">-- Tidak ditautkan --</option>
            @foreach($officials as $official)
                <option value="{{ $official->id }}" @selected(old('village_official_id', $greeting->village_official_id) == $official->id)>
                    {{ $official->name }} ({{ $official->position?->position_name }})
                </option>
            @endforeach
        </x-forms.select>
    </div>

    <x-forms.input name="headline" label="Judul Sambutan" :value="$greeting->headline" required />
    <x-forms.textarea name="excerpt" label="Kutipan Pembuka Singkat (Opsional)" :value="$greeting->excerpt" rows="2" />
    <x-forms.textarea name="body" label="Isi Lengkap Sambutan (HTML aman disanitasi otomatis)" :value="$greeting->body" rows="8" required />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="field_photo" class="mb-1.5 block text-sm font-medium text-ink">Foto Potret Resmi (Rasio 3:4 disarankan, maks 2 MB)</label>
            <input id="field_photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
        </div>
        <x-forms.input name="photo_alt" label="Teks Alternatif Foto (Alt Text)" :value="$greeting->photoMedia?->alt_text" />
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.sambutan.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
            @can('greetings.publish')
                <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Langsung</x-ui.button>
            @endcan
        </div>
    </div>
</form>
@endsection
