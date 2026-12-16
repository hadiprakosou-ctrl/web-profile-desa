@extends('layouts.admin')

@section('page_title', $item->exists ? 'Edit Informasi Publik PPID' : 'Tambah Informasi Publik PPID')
@section('back_url', route('admin.ppid.index'))
@section('back_label', 'Daftar PPID')
@section('back_short_label', 'PPID')

@section('content')
<form action="{{ $item->exists ? route('admin.ppid.update', $item) : route('admin.ppid.store') }}" method="POST" class="space-y-6 rounded-lg border border-line bg-white p-6">
    @csrf
    @if($item->exists) @method('PUT') @endif

    @if($item->exists)
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <div class="flex items-center gap-2 text-sm">
                <span class="text-ink-muted">Status Saat Ini:</span>
                <x-ui.badge :tone="$item->status->badgeTone()">{{ $item->status->label() }}</x-ui.badge>
            </div>
            @if($item->status === \App\Enums\ContentStatus::Published)
                <a href="{{ route('ppid.index', ['klasifikasi' => $item->classification->value]) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-brand-forest hover:underline">
                    Lihat di Portal PPID &rarr;
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-forms.input name="title" label="Judul Daftar Informasi" :value="$item->title" required />
        <x-forms.input name="slug" label="Slug URL (Opsional)" :value="$item->slug" helper="Kosongkan agar dibuat otomatis dari judul informasi." />

        <x-forms.select name="classification" label="Klasifikasi PPID" required>
            @foreach($classifications as $cls)
                <option value="{{ $cls->value }}" @selected(old('classification', $item->classification?->value) === $cls->value)>
                    {{ $cls->label() }}
                </option>
            @endforeach
        </x-forms.select>

        <x-forms.input name="responsible_unit" label="Unit Penanggung Jawab" :value="$item->responsible_unit" required />

        <x-forms.select name="document_id" label="Dokumen Publik Terkait (Opsional)">
            <option value="">-- Tidak Terhubung ke Dokumen --</option>
            @foreach($documents as $doc)
                <option value="{{ $doc->id }}" @selected((string) old('document_id', $item->document_id) === (string) $doc->id)>
                    {{ $doc->title }} ({{ $doc->document_year }})
                </option>
            @endforeach
        </x-forms.select>

        <x-forms.input name="published_year" type="number" min="2000" max="2100" label="Tahun Terbit Informasi" :value="$item->published_year ?? date('Y')" required />
    </div>

    <x-forms.input name="external_url" label="Tautan Eksternal Resmi (Opsional)" :value="$item->external_url" helper="Gunakan apabila dokumen/informasi merujuk ke portal resmi lain (mis. JDIH / Kemendesa)." />

    <x-forms.textarea name="summary" label="Ringkasan Isi Informasi Publik" :value="$item->summary" rows="4" required />

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
        <a href="{{ route('admin.ppid.index') }}" class="text-sm font-medium text-ink-muted hover:text-ink">&larr; Kembali</a>

        @if($adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="workflow_action" value="draft" variant="neutral">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="workflow_action" value="pending_review" variant="secondary">Ajukan Tinjau</x-ui.button>
                @if($adminUser?->can('services.publish'))
                    <x-ui.button type="submit" name="workflow_action" value="publish" variant="primary">Terbitkan ke PPID</x-ui.button>
                @endif
                @if($item->exists && $adminUser?->can('services.publish'))
                    <x-ui.button type="submit" name="workflow_action" value="archived" variant="danger">Arsipkan</x-ui.button>
                @endif
            </div>
        @endif
    </div>
</form>

@if($item->exists && $adminUser?->hasAnyPermission(['services.manage', 'services.publish']))
    <form action="{{ route('admin.ppid.destroy', $item) }}" method="POST" @submit="if (! confirm('Hapus item informasi PPID ini secara permanen?')) $event.preventDefault()" class="mt-4 flex justify-end">
        @csrf
        @method('DELETE')
        <x-ui.button type="submit" variant="danger">Hapus Item</x-ui.button>
    </form>
@endif
@endsection
