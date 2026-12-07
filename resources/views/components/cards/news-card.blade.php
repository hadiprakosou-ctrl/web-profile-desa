@props(['post'])

<article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-colors duration-150 hover:border-line-strong">
    <a href="{{ route('informasi.berita.show', $post->slug) }}"
       aria-label="Baca berita {{ $post->title }}"
       class="block aspect-[16/10] w-full overflow-hidden bg-surface-alt">
        @if($post->thumbnailMedia?->publicUrl())
            <img src="{{ $post->thumbnailMedia->publicUrl() }}"
                 alt="{{ $post->thumbnailMedia->alt_text ?: $post->title }}"
                 width="640"
                 height="400"
                 class="h-full w-full object-cover"
                 loading="lazy"
                 decoding="async">
        @else
            <div class="flex h-full w-full items-center justify-center bg-brand-mist text-brand-forest">
                <x-ui.icon name="newspaper" class="w-8 h-8 opacity-60" />
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
            @if($post->category)
                <span class="rounded bg-brand-mist px-2 py-0.5 font-semibold text-brand-forest">
                    {{ $post->category->name }}
                </span>
            @endif
            <time datetime="{{ $post->published_at?->toIso8601String() }}" class="tabular-nums">
                {{ $post->published_at?->translatedFormat('d M Y') ?? $post->created_at->translatedFormat('d M Y') }}
            </time>
        </div>

        <h3 class="mt-2.5 font-heading text-[17px] font-semibold leading-snug text-ink line-clamp-2">
            <a href="{{ route('informasi.berita.show', $post->slug) }}" class="hover:text-brand-forest hover:underline">
                {{ $post->title }}
            </a>
        </h3>

        <p class="mt-2 text-sm leading-relaxed text-ink-muted line-clamp-2">
            {{ $post->displayExcerpt(130) }}
        </p>

        <div class="mt-auto pt-4">
            <a href="{{ route('informasi.berita.show', $post->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-green hover:text-brand-forest hover:underline">
                <span>Baca Selengkapnya<span class="sr-only"> {{ $post->title }}</span></span>
                <x-ui.icon name="arrow-right" class="w-4 h-4" />
            </a>
        </div>
    </div>
</article>
