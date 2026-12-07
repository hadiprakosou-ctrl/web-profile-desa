@extends('layouts.public')

@section('title', 'Video Desa | '.($villageProfile?->official_name ?? 'Pemerintah Desa Satria Mekar'))

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Galeri', 'url' => route('galeri.index')],
            ['label' => 'Video Desa'],
        ]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">Video Dokumentasi Desa</h1>

        <div class="mt-5 flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('galeri.index') }}" class="inline-flex min-h-[40px] items-center rounded border border-line bg-white px-4 text-sm font-medium text-ink hover:bg-surface-alt whitespace-nowrap">
                Galeri Foto
            </a>
            <a href="{{ route('galeri.video') }}" class="inline-flex min-h-[40px] items-center rounded border border-brand-green bg-brand-mist px-4 text-sm font-semibold text-brand-forest whitespace-nowrap">
                Video Desa
            </a>
        </div>
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-10">
    @if($featuredVideo)
        <section class="rounded-lg border border-line bg-white overflow-hidden lg:grid lg:grid-cols-12">
            <div class="lg:col-span-7 aspect-video w-full bg-ink">
                <iframe
                    src="{{ $featuredVideo->embedUrl() }}"
                    title="{{ $featuredVideo->title }}"
                    class="h-full w-full border-0"
                    loading="lazy"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen
                ></iframe>
            </div>
            <div class="lg:col-span-5 p-6 flex flex-col">
                <div class="flex items-center gap-2">
                    <x-ui.badge tone="paddy">Video Unggulan</x-ui.badge>
                    @if($featuredVideo->formattedDuration())
                        <span class="text-xs font-medium text-ink-muted tabular-nums">{{ $featuredVideo->formattedDuration() }}</span>
                    @endif
                </div>
                <h2 class="mt-3 font-heading text-xl font-bold text-ink">{{ $featuredVideo->title }}</h2>
                @if($featuredVideo->description)
                    <p class="mt-3 text-sm leading-relaxed text-ink-muted">{{ $featuredVideo->description }}</p>
                @endif
                <div class="mt-auto pt-4">
                    <a href="{{ $featuredVideo->external_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-green hover:underline">
                        <span>Buka di YouTube</span>
                        <x-ui.icon name="external-link" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </section>

        @if($videos->isNotEmpty())
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($videos as $video)
                    <article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white">
                        <div class="relative aspect-video w-full bg-ink">
                            <iframe
                                src="{{ $video->embedUrl() }}"
                                title="{{ $video->title }}"
                                class="h-full w-full border-0"
                                loading="lazy"
                                allowfullscreen
                            ></iframe>
                            @if($video->formattedDuration())
                                <span class="pointer-events-none absolute bottom-2 right-2 rounded bg-[#081D2E]/90 px-2 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                                    {{ $video->formattedDuration() }}
                                </span>
                            @endif
                        </div>
                        <div class="p-4">
                            <h3 class="font-heading text-base font-bold text-ink">{{ $video->title }}</h3>
                            @if($video->description)
                                <p class="mt-1.5 text-sm text-ink-muted line-clamp-2">{{ $video->description }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$videos" />
        @endif
    @else
        <x-ui.empty-state
            icon="eye"
            title="Belum Ada Video Desa Terbit"
            description="Video profil maupun dokumentasi kegiatan resmi desa akan ditampilkan di halaman ini."
        />
    @endif
</div>
@endsection
