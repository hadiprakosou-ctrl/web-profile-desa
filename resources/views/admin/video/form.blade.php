@extends('layouts.admin')

@section('page_title', $video->exists ? 'Edit Video Desa' : 'Tambah Video Desa')
@section('back_url', route('admin.video.index'))
@section('back_label', 'Daftar Video')
@section('back_short_label', 'Video')

@section('content')
<form action="{{ $video->exists ? route('admin.video.update', $video) : route('admin.video.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($video->exists) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Video" :value="$video->title" required />
        <x-forms.input name="external_url" label="URL Video YouTube Resmi" type="url" :value="$video->external_url" required helper="Contoh: https://www.youtube.com/watch?v=dQw4w9WgXcQ" />
        <x-forms.input name="duration_seconds" label="Durasi (dalam detik, opsional)" type="number" :value="$video->duration_seconds" helper="Contoh: 342 untuk 05:42" />
        <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$video->slug" />
    </div>

    <x-forms.textarea name="description" label="Deskripsi Singkat Video" :value="$video->description" rows="4" />

    <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $video->is_featured) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
        <span>Jadikan Video Unggulan di Halaman Video Desa</span>
    </label>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.video.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Video</x-ui.button>
        </div>
    </div>
</form>
@endsection
