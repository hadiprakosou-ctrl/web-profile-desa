@props(['paginator'])

@if($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-5">
        <p class="text-[13px] text-ink-muted tabular-nums">
            Menampilkan {{ $paginator->firstItem() }} s.d. {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-1.5">
            @if($paginator->onFirstPage())
                <span class="inline-flex min-h-[40px] items-center px-3 rounded border border-line bg-surface-alt text-sm text-ink-muted cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[40px] items-center px-3 rounded border border-line-strong bg-white text-sm font-medium text-ink hover:bg-brand-mist hover:text-brand-forest">
                    Sebelumnya
                </a>
            @endif

            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[40px] items-center px-3 rounded border border-line-strong bg-white text-sm font-medium text-ink hover:bg-brand-mist hover:text-brand-forest">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex min-h-[40px] items-center px-3 rounded border border-line bg-surface-alt text-sm text-ink-muted cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>
    </nav>
@endif
