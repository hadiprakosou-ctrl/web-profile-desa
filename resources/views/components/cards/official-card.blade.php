@props(['official'])

<article class="flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-colors duration-150 hover:border-line-strong">
    <div class="aspect-[3/4] w-full overflow-hidden bg-brand-mist">
        @if($official->photoMedia?->publicUrl())
            <img src="{{ $official->photoMedia->publicUrl() }}"
                 alt="{{ $official->photoMedia->alt_text ?: 'Foto resmi '.$official->name }}"
                 class="h-full w-full object-cover object-top"
                 loading="lazy">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center bg-brand-mist text-brand-forest">
                <span class="font-heading text-2xl font-bold tracking-tight">{{ $official->initials() }}</span>
                <span class="mt-1 text-[11px] font-medium uppercase tracking-wider text-ink-muted">Potret Resmi</span>
            </div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-4">
        <p class="text-[12px] font-semibold uppercase tracking-wide text-brand-green">
            {{ $official->position?->position_name ?? 'Perangkat Desa' }}
        </p>
        <h3 class="mt-1 font-heading text-[16px] font-semibold leading-snug text-ink">
            {{ $official->name }}
        </h3>
        @if($official->position?->unit_name)
            <p class="mt-1 text-xs text-ink-muted">{{ $official->position->unit_name }}</p>
        @endif
        @if($official->term_start || $official->term_end)
            <p class="mt-auto pt-3 text-xs text-ink-muted tabular-nums">
                Periode {{ $official->term_start?->format('Y') ?? 'Belum tersedia' }} s.d. {{ $official->term_end?->format('Y') ?? 'Sekarang' }}
            </p>
        @endif
    </div>
</article>
