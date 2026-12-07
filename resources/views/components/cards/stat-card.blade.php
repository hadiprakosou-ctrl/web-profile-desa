@props([
    'label',
    'value' => null,
    'unit' => null,
    'emptyText' => 'Belum tersedia',
])

<div {{ $attributes->merge(['class' => 'px-4 py-4 md:px-6 md:py-5']) }}>
    <p class="text-[12px] font-semibold uppercase tracking-[0.06em] text-ink-muted">{{ $label }}</p>
    @if($value !== null && $value !== '')
        <p class="mt-1.5 font-heading text-2xl md:text-[28px] font-bold tracking-tight text-ink tabular-nums">
            {{ $value }}@if($unit)<span class="ml-1 text-sm font-medium text-ink-muted">{{ $unit }}</span>@endif
        </p>
    @else
        <p class="mt-2 text-sm font-medium text-ink-muted">{{ $emptyText }}</p>
    @endif
</div>
