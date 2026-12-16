@props(['business'])

<article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-colors duration-150 hover:border-line-strong">
    <a href="{{ route('potensi.umkm.show', $business->slug) }}"
       aria-label="Lihat profil usaha {{ $business->business_name }}"
       class="block aspect-[4/3] w-full overflow-hidden bg-brand-mist">
        @if($business->coverMedia?->publicUrl())
            <img src="{{ $business->coverMedia->publicUrl() }}"
                 @if($businessSrcset = $business->coverMedia->srcset([240, 320, 480], 720)) srcset="{{ $businessSrcset }}" sizes="(max-width: 640px) 160px, (max-width: 1024px) 320px, 380px" @endif
                 alt="{{ $business->coverMedia->alt_text ?: $business->business_name }}"
                 width="640"
                 height="480"
                 class="h-full w-full object-cover"
                 loading="lazy"
                 decoding="async">
        @else
            <div class="flex h-full w-full items-center justify-center text-brand-forest">
                <x-ui.icon name="store" class="w-9 h-9 opacity-60" />
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            @if($business->category)
                <span class="rounded bg-brand-mist px-2 py-0.5 font-semibold text-brand-forest">
                    {{ $business->category->name }}
                </span>
            @endif
            @if($business->administrativeUnit)
                <span class="rounded bg-surface-alt border border-line px-2 py-0.5 text-ink-muted">
                    {{ $business->administrativeUnit->unit_name }}
                </span>
            @endif
        </div>

        <h3 class="mt-2.5 font-heading text-[17px] font-semibold leading-snug text-ink">
            <a href="{{ route('potensi.umkm.show', $business->slug) }}" class="hover:text-brand-forest hover:underline">
                {{ $business->business_name }}
            </a>
        </h3>

        <p class="mt-1 text-xs font-medium text-ink-muted">
            Pemilik: {{ $business->owner_display_name }}
        </p>

        @if($business->description)
            <p class="mt-2 text-sm leading-relaxed text-ink-muted line-clamp-2">
                {{ $business->description }}
            </p>
        @endif

        <div class="mt-auto pt-4 flex flex-wrap items-center gap-2">
            <x-ui.button :href="route('potensi.umkm.show', $business->slug)" variant="secondary" size="sm" class="flex-1">
                <span>Detail Usaha<span class="sr-only"> {{ $business->business_name }}</span></span>
            </x-ui.button>

            @if($business->whatsappHref())
                <x-ui.button :href="$business->whatsappHref()" variant="primary" size="sm" target="_blank" rel="noopener">
                    <x-ui.icon name="message-square" class="w-3.5 h-3.5" />
                    <span>Hubungi<span class="sr-only"> {{ $business->business_name }}</span></span>
                </x-ui.button>
            @endif
        </div>
    </div>
</article>
