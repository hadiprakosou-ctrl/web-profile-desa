@extends('layouts.admin')

@section('page_title', $guide->exists ? 'Edit Panduan Layanan Surat' : 'Tambah Panduan Layanan Surat')
@section('back_url', route('admin.layanan.index'))
@section('back_label', 'Panduan Layanan')
@section('back_short_label', 'Layanan')

@section('content')
<form action="{{ $guide->exists ? route('admin.layanan.update', $guide) : route('admin.layanan.store') }}" method="POST" class="space-y-6 rounded-lg border border-line bg-white p-6">
    @csrf
    @if($guide->exists) @method('PUT') @endif

    @if($guide->exists)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <div class="flex items-center gap-2 text-sm">
                <span class="text-ink-muted">Status Saat Ini:</span>
                <x-ui.badge :tone="$guide->status->badgeTone()">{{ $guide->status->label() }}</x-ui.badge>
            </div>
            @if($guide->status === \App\Enums\ContentStatus::Published)
                <a href="{{ route('layanan.show', $guide->slug) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-forest hover:underline">
                    Lihat di Halaman Publik &rarr;
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Nama Layanan Surat" :value="$guide->title" required />
        <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$guide->slug" helper="Kosongkan agar dibuat otomatis dari nama layanan." />

        <x-forms.select name="category" label="Kategori Layanan" required>
            @foreach($categories as $category)
                <option value="{{ $category->value }}" @selected(old('category', $guide->category?->value) === $category->value)>
                    {{ $category->label() }}
                </option>
            @endforeach
        </x-forms.select>

        <x-forms.select name="form_document_id" label="Blangko / Formulir PDF Pendukung (Opsional)">
            <option value="">-- Tidak Ada Formulir --</option>
            @foreach($documents as $doc)
                <option value="{{ $doc->id }}" @selected((string) old('form_document_id', $guide->form_document_id) === (string) $doc->id)>
                    {{ $doc->title }} ({{ $doc->document_year }})
                </option>
            @endforeach
        </x-forms.select>

        <x-forms.input name="estimated_duration" label="Estimasi Waktu Selesai" :value="$guide->estimated_duration" required />
        <x-forms.input name="fee_note" label="Ketentuan Biaya" :value="$guide->fee_note" required />
        <x-forms.input name="service_hours" label="Jam Layanan Loket (Opsional)" :value="$guide->service_hours" helper="Kosongkan untuk memakai jam layanan default kantor desa." />
        <x-forms.input name="sort_order" type="number" min="0" max="999" label="Urutan Tampil" :value="$guide->sort_order ?? 1" required />
    </div>

    <x-forms.textarea name="summary" label="Ringkasan Singkat Layanan" :value="$guide->summary" rows="3" required />

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <x-forms.textarea
            name="requirements_text"
            label="Daftar Persyaratan Berkas (Satu baris per item)"
            :value="implode(PHP_EOL, $guide->requirements_json ?? [])"
            rows="6"
            helper="Tulis tiap persyaratan di baris baru. Akan ditampilkan sebagai daftar bernomor rapi."
            required
        />

        <x-forms.textarea
            name="steps_text"
            label="Alur / Langkah Pengurusan (Satu baris per langkah)"
            :value="implode(PHP_EOL, $guide->steps_json ?? [])"
            rows="6"
            helper="Tulis langkah berurutan mulai dari pengantar RT/RW hingga loket balai desa."
            required
        />
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.layanan.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>

        @if($adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Tinjau</x-ui.button>
                @if($adminUser?->can('services.publish'))
                    <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan Layanan</x-ui.button>
                @endif
                @if($guide->exists && $adminUser?->can('services.publish'))
                    <x-ui.button type="submit" name="workflow_action" value="archived" variant="danger">Arsipkan</x-ui.button>
                @endif
            </div>
        @endif
    </div>
</form>

@if($guide->exists && $adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
    <form action="{{ route('admin.layanan.destroy', $guide) }}" method="POST" @submit="if (! confirm('Hapus panduan layanan ini secara permanen?')) $event.preventDefault()" class="mt-4 flex justify-end">
        @csrf
        @method('DELETE')
        <x-ui.button type="submit" variant="danger">Hapus Panduan</x-ui.button>
    </form>
@endif
@endsection
