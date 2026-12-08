@extends('layouts.public')

@section('title', 'Portal Informasi Publik (PPID) | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))
@section('meta_description', 'Daftar Informasi Publik Desa Satria Mekar meliputi Informasi Berkala, Serta-Merta, dan Tersedia Setiap Saat sesuai amanat keterbukaan informasi publik.')

@section('content')
<div class="border-b border-line bg-surface-alt py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Informasi Publik (PPID)']]" />
        <h1 class="font-heading text-2xl font-bold text-ink sm:text-[32px]">Portal Informasi Publik (PPID Desa)</h1>
        <p class="mt-2 max-w-3xl text-sm text-ink-muted">
            Daftar Informasi Publik Desa sesuai klasifikasi Undang-Undang Keterbukaan Informasi Publik (Berkala, Serta-Merta, dan Tersedia Setiap Saat) yang dapat diakses langsung oleh masyarakat.
        </p>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
    <div class="mb-8 flex flex-wrap items-center gap-2">
        <a href="{{ route('ppid.index') }}"
           class="inline-flex min-h-[40px] items-center rounded-full border px-4 text-sm font-medium transition-colors {{ $classificationFilter === '' ? 'border-brand-forest bg-brand-forest text-white' : 'border-line-strong bg-white text-ink hover:bg-surface-alt' }}">
            Semua Klasifikasi
        </a>
        @foreach($classifications as $cls)
            <a href="{{ route('ppid.index', ['klasifikasi' => $cls->value]) }}"
               class="inline-flex min-h-[40px] items-center rounded-full border px-4 text-sm font-medium transition-colors {{ $classificationFilter === $cls->value ? 'border-brand-forest bg-brand-forest text-white' : 'border-line-strong bg-white text-ink hover:bg-surface-alt' }}">
                {{ $cls->label() }}
            </a>
        @endforeach
    </div>

    @if($items->isNotEmpty())
        <div class="space-y-4">
            @foreach($items as $item)
                @php
                    $rawExternal = trim((string) ($item->external_url ?? ''));
                    $isSafeInternal = \Illuminate\Support\Str::startsWith($rawExternal, '/')
                        && ! \Illuminate\Support\Str::startsWith($rawExternal, '//')
                        && ! str_contains($rawExternal, '\\');
                    $scheme = strtolower((string) parse_url($rawExternal, PHP_URL_SCHEME));
                    $isSafeHttp = filter_var($rawExternal, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
                    $safeExternal = ($rawExternal !== '' && ($isSafeInternal || $isSafeHttp)) ? $rawExternal : null;
                @endphp
                <article class="rounded-lg border border-line bg-white p-5 sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :tone="$item->classification->badgeTone()">{{ $item->classification->label() }}</x-ui.badge>
                                <span class="text-xs font-medium text-ink-muted">Tahun {{ $item->published_year }}</span>
                                <span class="text-xs text-ink-muted">&bull; Unit Penanggung Jawab: <strong class="text-ink">{{ $item->responsible_unit }}</strong></span>
                            </div>
                            <h2 class="font-heading text-lg font-bold text-ink">{{ $item->title }}</h2>
                            <p class="text-sm leading-relaxed text-ink-muted">{{ $item->summary }}</p>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2 sm:flex-col sm:items-end">
                            @if($item->document)
                                <a href="{{ route('dokumen.unduh', $item->document->slug) }}"
                                   class="inline-flex min-h-[44px] items-center gap-2 rounded bg-brand-forest px-4 text-sm font-semibold text-white hover:bg-brand-green">
                                    <x-ui.icon name="download" class="h-4 w-4" />
                                    <span>Unduh Dokumen</span>
                                </a>
                                <a href="{{ route('dokumen.show', $item->document->slug) }}"
                                   class="inline-flex min-h-[38px] items-center gap-1.5 text-xs font-semibold text-brand-forest hover:underline">
                                    <span>Lihat Detail Arsip</span>
                                    <x-ui.icon name="arrow-right" class="h-3.5 w-3.5" />
                                </a>
                            @elseif($safeExternal)
                                <a href="{{ $safeExternal }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex min-h-[44px] items-center gap-2 rounded border border-line-strong bg-white px-4 text-sm font-semibold text-brand-forest hover:bg-brand-mist">
                                    <span>Buka Tautan Resmi</span>
                                    <x-ui.icon name="external-link" class="h-4 w-4" />
                                </a>
                            @else
                                <span class="inline-flex min-h-[40px] items-center rounded bg-surface-alt px-3 text-xs font-medium text-ink-muted">
                                    Tersedia di Sekretariat PPID Desa
                                </span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <x-ui.empty-state
            title="Daftar Informasi PPID Belum Tersedia"
            description="Belum ada daftar informasi publik untuk klasifikasi yang dipilih."
            icon="shield-check"
        >
            @if($classificationFilter !== '')
                <a href="{{ route('ppid.index') }}" class="inline-flex min-h-[44px] items-center rounded bg-brand-forest px-4 text-sm font-semibold text-white">
                    Tampilkan Semua Klasifikasi
                </a>
            @endif
        </x-ui.empty-state>
    @endif
</div>
@endsection
