@props([
    'icon' => 'info',
    'title' => 'Informasi belum tersedia',
    'description' => 'Data untuk bagian ini belum dipublikasikan oleh Pemerintah Desa Satria Mekar.',
    'actionHref' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-dashed border-line-strong bg-surface-alt px-6 py-10 text-center']) }}>
    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-md border border-line bg-white text-ink-muted">
        <x-ui.icon :name="$icon" class="w-6 h-6" />
    </div>
    <h3 class="font-heading text-base font-semibold text-ink">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-md text-sm text-ink-muted">{{ $description }}</p>
    @if($actionHref && $actionLabel)
        <div class="mt-5">
            <x-ui.button :href="$actionHref" variant="secondary" size="sm">
                {{ $actionLabel }}
            </x-ui.button>
        </div>
    @endif
</div>
