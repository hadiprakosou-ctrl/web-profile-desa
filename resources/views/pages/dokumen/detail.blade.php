@extends('layouts.public')

@section('title', $document->title.' | Dokumen Publik')
@section('meta_description', $document->description ?: 'Metadata dokumen publik resmi Pemerintah Desa Satria Mekar.')

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[960px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Dokumen Publik', 'href' => route('dokumen.index')], ['label' => $document->title]]" />
        <h1 class="mt-3 font-heading text-2xl sm:text-[32px] font-bold text-ink">{{ $document->title }}</h1>
        @if($document->description)
            <p class="mt-2 max-w-[68ch] text-base leading-relaxed text-ink-muted">{{ $document->description }}</p>
        @endif
    </div>
</div>

<div class="mx-auto max-w-[960px] px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
    <p class="mb-6 rounded-md border border-line bg-brand-mist p-4 text-sm text-brand-forest">Dokumen ini telah melalui verifikasi klasifikasi informasi publik dan tersedia melalui penyimpanan terlindungi.</p>

    <dl class="grid grid-cols-1 gap-4 rounded-lg border border-line bg-white p-5 sm:grid-cols-2 sm:p-6">
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Kategori</dt><dd class="mt-1 font-medium text-ink">{{ $document->category?->name ?? 'Dokumen Publik' }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Tahun</dt><dd class="mt-1 font-medium text-ink">{{ $document->document_year }}</dd></div>
        @if($document->document_number)
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Nomor Dokumen</dt><dd class="mt-1 font-medium text-ink">{{ $document->document_number }}</dd></div>
        @endif
        @if($document->document_date)
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Tanggal Dokumen</dt><dd class="mt-1 font-medium text-ink">{{ $document->document_date->translatedFormat('d F Y') }}</dd></div>
        @endif
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Format &amp; Ukuran</dt><dd class="mt-1 font-medium text-ink">{{ $document->fileExtensionLabel() }} &bull; {{ $document->mediaAsset?->humanSize() }}</dd></div>
    </dl>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
        <x-ui.button :href="route('dokumen.unduh', $document->slug)" variant="primary">
            <x-ui.icon name="download" class="h-4 w-4" />
            <span>Unduh Dokumen</span>
        </x-ui.button>
        <x-ui.button :href="route('dokumen.index')" variant="secondary">Kembali ke Daftar Dokumen</x-ui.button>
    </div>
</div>
@endsection
