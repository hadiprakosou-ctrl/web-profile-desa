@extends('layouts.admin')

@section('page_title', $document->exists ? 'Edit Dokumen: '.$document->title : 'Unggah Dokumen Publik Baru')
@section('back_url', route('admin.dokumen.index'))
@section('back_label', 'Daftar Dokumen')
@section('back_short_label', 'Dokumen')

@section('content')
<form action="{{ $document->exists ? route('admin.dokumen.update', $document) : route('admin.dokumen.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-6 space-y-5">
    @csrf
    @if($document->exists) @method('PUT') @endif

    <x-ui.alert tone="info" title="Klasifikasi Bebas Data Pribadi (UU PDP &amp; UU KIP)">
        Pastikan dokumen tidak memuat daftar NIK, nomor KK, alamat pribadi warga, maupun daftar nama penerima bantuan sosial individual.
    </x-ui.alert>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Dokumen" :value="$document->title" required />
        <x-forms.select name="category_id" label="Kategori Dokumen" required>
            <option value="">-- Pilih Kategori --</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $document->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </x-forms.select>
        <x-forms.input name="document_number" label="Nomor Dokumen / Perdes (Opsional)" :value="$document->document_number" />
        <x-forms.input name="document_year" label="Tahun Dokumen" type="number" :value="$document->document_year ?: date('Y')" required />
        <x-forms.input name="document_date" label="Tanggal Penetapan (Opsional)" type="date" :value="$document->document_date?->format('Y-m-d')" />
        <x-forms.select name="visibility" label="Klasifikasi Visibilitas" required>
            <option value="private" @selected(old('visibility', $document->visibility ?? 'private') === 'private')>Privat (Hanya Internal Admin)</option>
            <option value="public" @selected(old('visibility', $document->visibility) === 'public')>Publik (Terbuka untuk Unduhan Masyarakat)</option>
        </x-forms.select>
    </div>

    <x-forms.textarea name="description" label="Ringkasan Isi Dokumen" :value="$document->description" rows="3" />

    <div>
        <label for="doc_file" class="mb-1.5 block text-sm font-medium text-ink">
            Berkas Dokumen (PDF / DOCX / XLSX, maks 10 MB) @if(!$document->exists) <span class="text-semantic-danger-text">*</span> @endif
        </label>
        <input id="doc_file" type="file" name="document_file" accept=".pdf,.docx,.xlsx" @if(!$document->exists) required @endif class="block w-full text-sm text-ink file:mr-3 file:rounded file:border file:border-line-strong file:bg-surface-alt file:px-3 file:py-2">
    </div>

    <label class="flex items-center gap-2 text-sm font-medium text-ink cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $document->is_featured) ? 'checked' : '' }} class="h-4 w-4 rounded border-line-strong text-brand-green">
        <span>Tampilkan di Seksi Dokumen Pilihan Beranda</span>
    </label>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.dokumen.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
            <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Review</x-ui.button>
            @can('documents.publish')
                <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Dokumen</x-ui.button>
            @endcan
        </div>
    </div>
</form>
@endsection
