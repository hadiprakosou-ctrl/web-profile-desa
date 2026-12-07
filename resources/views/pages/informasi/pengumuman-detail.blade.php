@extends('layouts.public')

@section('title', $announcement->title.' | Pengumuman Resmi Desa')

@section('content')
<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <div class="mx-auto max-w-[760px]">
        <x-ui.breadcrumb :items="[
            ['label' => 'Informasi Desa', 'url' => route('informasi.berita.index')],
            ['label' => 'Pengumuman', 'url' => route('informasi.pengumuman.index')],
            ['label' => \Illuminate\Support\Str::limit($announcement->title, 45)],
        ]" />

        <article class="rounded-lg border border-line bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-3 text-xs text-ink-muted">
                <x-ui.badge :tone="$announcement->priority->badgeTone()" :icon="$announcement->priority->icon()">
                    {{ $announcement->priority->label() }}
                </x-ui.badge>
                @if($announcement->starts_at)
                    <span class="tabular-nums">Mulai: {{ $announcement->starts_at->translatedFormat('d F Y') }}</span>
                @endif
                @if($announcement->ends_at)
                    <span class="tabular-nums">Berlaku s.d.: {{ $announcement->ends_at->translatedFormat('d F Y') }}</span>
                @endif
            </div>

            <h1 class="mt-4 font-heading text-2xl sm:text-[30px] font-bold leading-tight text-ink">
                {{ $announcement->title }}
            </h1>

            <div class="mt-6 editorial-prose">
                {!! $announcement->content !!}
            </div>

            @if($announcement->attachmentMedia?->publicUrl())
                <div class="mt-8 rounded-md border border-line bg-surface-alt p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-ui.icon name="file-text" class="w-5 h-5 text-brand-forest shrink-0" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink truncate">{{ $announcement->attachmentMedia->original_name }}</p>
                            <p class="text-xs text-ink-muted tabular-nums">{{ $announcement->attachmentMedia->humanSize() }}</p>
                        </div>
                    </div>
                    <x-ui.button :href="$announcement->attachmentMedia->publicUrl()" variant="primary" size="sm" target="_blank" rel="noopener">
                        <x-ui.icon name="download" class="w-4 h-4" />
                        <span>Unduh Lampiran</span>
                    </x-ui.button>
                </div>
            @endif

            <div class="mt-8 border-t border-line pt-5">
                <a href="{{ route('informasi.pengumuman.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-green hover:underline">
                    <x-ui.icon name="arrow-left" class="w-4 h-4" />
                    <span>Kembali ke Daftar Pengumuman</span>
                </a>
            </div>
        </article>
    </div>
</div>
@endsection
