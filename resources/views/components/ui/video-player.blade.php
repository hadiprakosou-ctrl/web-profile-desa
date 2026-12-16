@props([
    'video',
    'priority' => false,
    'showDuration' => false,
])

<div
    x-data="{ playing: false }"
    {{ $attributes->merge(['class' => 'relative aspect-video w-full overflow-hidden bg-[#081D2E]']) }}
>
    <div x-show="!playing" class="relative h-full w-full">
        <img
            src="{{ $video->thumbnailUrl() }}"
            alt="{{ $video->title }}"
            class="h-full w-full object-cover"
            @if($priority) fetchpriority="high" @else loading="lazy" @endif
            decoding="async"
        >
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#081D2E]/65 via-[#081D2E]/20 to-transparent"></div>
        <button
            type="button"
            @click="playing = true"
            aria-label="Putar video: {{ $video->title }}"
            class="group absolute inset-0 flex h-full w-full cursor-pointer items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-inset"
        >
            <span class="flex h-14 w-14 items-center justify-center rounded-full border border-white/30 bg-[#081D2E]/85 text-white shadow-lg backdrop-blur-sm transition-transform duration-150 group-hover:scale-105 group-hover:bg-brand-forest">
                <svg class="ml-0.5 h-6 w-6 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                    <polygon points="6,4 20,12 6,20" />
                </svg>
            </span>
        </button>
        @if($showDuration && $video->formattedDuration())
            <span class="pointer-events-none absolute bottom-2 right-2 rounded bg-[#081D2E]/90 px-2 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                {{ $video->formattedDuration() }}
            </span>
        @endif
    </div>

    <template x-if="playing">
        <iframe
            src="{{ $video->embedUrl() }}&autoplay=1"
            title="{{ $video->title }}"
            class="h-full w-full border-0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
        ></iframe>
    </template>
</div>
