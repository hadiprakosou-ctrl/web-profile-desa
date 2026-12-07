@extends('layouts.public')

@section('title', 'Galeri Foto Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[['label' => 'Galeri Foto']]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Galeri Dokumentasi Kegiatan</h1>

        <div class="mt-5 flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('galeri.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-brand-green bg-brand-mist px-4 text-sm font-semibold text-brand-forest whitespace-nowrap">
                Galeri Foto
            </a>
            <a href="{{ route('galeri.video') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Video Desa
            </a>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    @if($categories->isNotEmpty() || $years->isNotEmpty())
        <form action="{{ route('galeri.index') }}" method="GET" class="mb-8 rounded-lg border border-line bg-white p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <select name="kategori" class="min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="tahun" class="min-h-[44px] rounded border border-line-strong bg-white px-3 text-base md:text-sm">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected($year === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="primary">Terapkan Filter</x-ui.button>
            </div>
        </form>
    @endif

    @if($albums->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($albums as $album)
                <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-colors duration-150 hover:border-line-strong">
                    <a href="{{ route('galeri.show', $album->slug) }}" class="relative block aspect-[4/3] w-full overflow-hidden bg-brand-mist">
                        @if($album->displayCoverUrl())
                            <img src="{{ $album->displayCoverUrl() }}" alt="{{ $album->title }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-brand-forest">
                                <x-ui.icon name="image" class="w-9 h-9 opacity-60" />
                            </div>
                        @endif
                        <span class="absolute bottom-2.5 right-2.5 rounded bg-[#081D2E]/90 px-2.5 py-1 text-xs font-semibold text-white tabular-nums">
                            {{ $album->items_count }} Foto
                        </span>
                    </a>

                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                            @if($album->category)
                                <span class="rounded bg-brand-mist px-2 py-0.5 font-semibold text-brand-forest">{{ $album->category }}</span>
                            @endif
                            @if($album->event_date)
                                <time datetime="{{ $album->event_date->toDateString() }}" class="tabular-nums">{{ $album->event_date->translatedFormat('d M Y') }}</time>
                            @endif
                        </div>
                        <h2 class="mt-2.5 font-heading text-lg font-bold text-ink">
                            <a href="{{ route('galeri.show', $album->slug) }}" class="hover:text-brand-forest hover:underline">{{ $album->title }}</a>
                        </h2>
                        @if($album->location)
                            <p class="mt-1 text-xs text-ink-muted">{{ $album->location }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$albums" />
    @else
        <x-ui.empty-state
            icon="image"
            title="Belum Ada Album Foto Terbit"
            description="Album dokumentasi kegiatan resmi Desa Satria Mekar belum dipublikasikan."
        />
    @endif
</div>
@endsection
