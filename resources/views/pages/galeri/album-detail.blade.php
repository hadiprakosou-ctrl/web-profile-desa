@extends('layouts.public')

@section('title', $album->title.' | Galeri Foto Desa')

@section('content')
<div class="bg-surface-alt border-b border-line py-6 sm:py-8">
    <div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Galeri', 'url' => route('galeri.index')],
            ['label' => $album->title],
        ]" />
        <h1 class="font-heading text-2xl sm:text-[32px] font-bold text-ink">{{ $album->title }}</h1>

        <div class="mt-2 flex flex-wrap items-center gap-4 text-sm text-ink-muted">
            @if($album->event_date)
                <span class="inline-flex items-center gap-1.5 tabular-nums">
                    <x-ui.icon name="calendar" class="w-4 h-4" />
                    {{ $album->event_date->translatedFormat('d F Y') }}
                </span>
            @endif
            @if($album->location)
                <span class="inline-flex items-center gap-1.5">
                    <x-ui.icon name="map-pin" class="w-4 h-4" />
                    {{ $album->location }}
                </span>
            @endif
            <span class="tabular-nums">{{ $album->items->count() }} Foto</span>
        </div>

        @if($album->description)
            <p class="mt-3 max-w-[68ch] text-[15px] text-ink-muted">{{ $album->description }}</p>
        @endif
    </div>
</div>

<div class="mx-auto max-w-[1240px] px-4 sm:px-6 lg:px-8 py-8 sm:py-10"
     x-data="{
        items: @js($lightboxItems),
        activeIndex: null,
        touchStartX: 0,
        open(idx) { this.activeIndex = idx; },
        close() { this.activeIndex = null; },
        prev() { if (this.activeIndex !== null) this.activeIndex = (this.activeIndex - 1 + this.items.length) % this.items.length; },
        next() { if (this.activeIndex !== null) this.activeIndex = (this.activeIndex + 1) % this.items.length; }
     }"
     @keydown.escape.window="close()"
     @keydown.arrow-left.window="prev()"
     @keydown.arrow-right.window="next()">

    @if($album->items->isNotEmpty())
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @foreach($album->items as $item)
                @if($item->mediaAsset?->publicUrl())
                    <figure class="overflow-hidden rounded-lg border border-line bg-white">
                        <button type="button"
                                @click="open({{ $loop->index }})"
                                class="block aspect-[4/3] w-full overflow-hidden bg-surface-alt focus:outline-none">
                            <img src="{{ $item->mediaAsset->publicUrl() }}"
                                 alt="{{ $item->alt_text }}"
                                 class="h-full w-full object-cover"
                                 loading="lazy">
                        </button>
                        @if($item->caption || $item->photographer_credit)
                            <figcaption class="p-3 text-xs text-ink-muted space-y-0.5">
                                @if($item->caption)
                                    <p class="font-medium text-ink line-clamp-2">{{ $item->caption }}</p>
                                @endif
                                @if($item->photographer_credit)
                                    <p>Dokumentasi: {{ $item->photographer_credit }}</p>
                                @endif
                            </figcaption>
                        @endif
                    </figure>
                @endif
            @endforeach
        </div>

        {{-- Lightbox Solid Dark Backdrop (#081D2E / 0.96, zero blur) --}}
        <div x-show="activeIndex !== null"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-label="Penampil Foto Galeri"
             @touchstart="touchStartX = $event.changedTouches[0].screenX"
             @touchend="const diff = $event.changedTouches[0].screenX - touchStartX; if (diff > 45) prev(); else if (diff < -45) next();"
             class="fixed inset-0 z-50 flex flex-col justify-between bg-[#081D2E]/[0.96] text-white p-4 sm:p-6">

            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold tabular-nums" x-text="(activeIndex + 1) + ' / ' + items.length"></span>
                <button type="button"
                        @click="close()"
                        aria-label="Tutup lightbox"
                        class="flex h-12 w-12 items-center justify-center rounded-md border border-white/20 bg-white/10 hover:bg-white/20">
                    <x-ui.icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <div class="relative flex flex-1 items-center justify-center min-h-0 py-4">
                <button type="button"
                        x-show="items.length > 1"
                        @click="prev()"
                        aria-label="Foto sebelumnya"
                        class="absolute left-2 sm:left-4 z-10 flex h-12 w-12 items-center justify-center rounded-md border border-white/20 bg-[#081D2E]/85 hover:bg-brand-green">
                    <x-ui.icon name="arrow-left" class="w-5 h-5" />
                </button>

                <template x-if="activeIndex !== null && items[activeIndex]">
                    <img :src="items[activeIndex].url" :alt="items[activeIndex].alt" class="max-h-full max-w-full rounded object-contain">
                </template>

                <button type="button"
                        x-show="items.length > 1"
                        @click="next()"
                        aria-label="Foto berikutnya"
                        class="absolute right-2 sm:right-4 z-10 flex h-12 w-12 items-center justify-center rounded-md border border-white/20 bg-[#081D2E]/85 hover:bg-brand-green">
                    <x-ui.icon name="arrow-right" class="w-5 h-5" />
                </button>
            </div>

            <div class="mx-auto w-full max-w-3xl text-center space-y-3">
                <template x-if="activeIndex !== null && items[activeIndex]">
                    <div class="text-sm">
                        <p class="font-medium text-white" x-text="items[activeIndex].caption || items[activeIndex].alt"></p>
                        <p class="text-xs text-white/70 mt-0.5" x-show="items[activeIndex].credit" x-text="'Dokumentasi: ' + items[activeIndex].credit"></p>
                    </div>
                </template>

                <div class="hidden md:flex justify-center gap-2 overflow-x-auto pb-1" x-show="items.length > 1">
                    <template x-for="(thumb, idx) in items" :key="idx">
                        <button type="button" @click="activeIndex = idx" class="h-12 w-16 shrink-0 overflow-hidden rounded border-2" :class="idx === activeIndex ? 'border-brand-paddy' : 'border-transparent opacity-60'">
                            <img :src="thumb.url" :alt="thumb.alt" class="h-full w-full object-cover">
                        </button>
                    </template>
                </div>
            </div>
        </div>
    @else
        <x-ui.empty-state icon="image" title="Album Belum Memiliki Foto" description="Foto kegiatan untuk album ini belum diunggah." />
    @endif
</div>
@endsection
