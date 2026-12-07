@extends('layouts.public')

@section('title', 'Pengumuman Resmi | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Informasi Desa', 'url' => route('informasi.berita.index')], ['label' => 'Pengumuman']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Pengumuman Resmi Desa</h1>

        <div class="mt-5 flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('informasi.berita.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Berita Desa
            </a>
            <a href="{{ route('informasi.pengumuman.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-brand-green bg-brand-mist px-4 text-sm font-semibold text-brand-forest whitespace-nowrap">
                Pengumuman
            </a>
            <a href="{{ route('informasi.agenda.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Agenda Kegiatan
            </a>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('informasi.pengumuman.index') }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $priority === '' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Semua</a>
        <a href="{{ route('informasi.pengumuman.index', ['prioritas' => 'penting']) }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $priority === 'penting' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Prioritas Penting</a>
        <a href="{{ route('informasi.pengumuman.index', ['prioritas' => 'info']) }}" class="rounded border px-3.5 py-2 text-sm font-medium {{ $priority === 'info' ? 'border-brand-green bg-brand-mist text-brand-forest font-semibold' : 'border-line bg-white text-ink hover:bg-surface-alt' }}">Informasi Umum</a>
    </div>

    @if($announcements->isNotEmpty())
        <div class="space-y-4">
            @foreach($announcements as $item)
                <article class="rounded-lg border border-line bg-white p-5 sm:p-6 transition-colors duration-150 hover:border-line-strong">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <x-ui.badge :tone="$item->priority->badgeTone()" :icon="$item->priority->icon()">
                                    {{ $item->priority->label() }}
                                </x-ui.badge>
                                @if($item->starts_at || $item->ends_at)
                                    <span class="text-ink-muted tabular-nums">
                                        @if($item->starts_at) Mulai {{ $item->starts_at->translatedFormat('d M Y') }} @endif
                                        @if($item->ends_at) &bull; Berlaku s.d. {{ $item->ends_at->translatedFormat('d M Y') }} @endif
                                    </span>
                                @endif
                            </div>

                            <h2 class="mt-2.5 font-heading text-lg font-bold text-ink">
                                <a href="{{ route('informasi.pengumuman.show', $item->slug) }}" class="hover:text-brand-forest hover:underline">
                                    {{ $item->title }}
                                </a>
                            </h2>

                            <p class="mt-1.5 text-sm text-ink-muted line-clamp-2">
                                {{ \Illuminate\Support\Str::limit(trim(strip_tags($item->content)), 200) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($item->attachmentMedia?->publicUrl())
                                <x-ui.button :href="$item->attachmentMedia->publicUrl()" variant="neutral" size="sm" target="_blank" rel="noopener">
                                    <x-ui.icon name="download" class="w-4 h-4" />
                                    <span>Lampiran</span>
                                </x-ui.button>
                            @endif
                            <x-ui.button :href="route('informasi.pengumuman.show', $item->slug)" variant="secondary" size="sm">
                                Detail
                            </x-ui.button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$announcements" />
    @else
        <x-ui.empty-state
            icon="megaphone"
            title="Belum Ada Pengumuman Aktif"
            description="Saat ini tidak terdapat pengumuman aktif yang sedang berlaku."
        />
    @endif
</div>
@endsection
