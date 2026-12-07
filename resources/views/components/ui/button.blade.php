@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
    'size' => 'md',
])

@php
$variants = [
    'primary' => 'bg-brand-green text-white border border-brand-green hover:bg-brand-green-hover hover:border-brand-green-hover active:bg-brand-forest',
    'secondary' => 'bg-white text-brand-forest border border-brand-green hover:bg-brand-mist',
    'ghost' => 'bg-transparent text-brand-green border border-transparent hover:text-brand-forest hover:underline',
    'danger' => 'bg-semantic-danger-text text-white border border-semantic-danger-text hover:opacity-90',
    'neutral' => 'bg-white text-ink border border-line-strong hover:bg-surface-alt',
];

$sizes = [
    'sm' => 'min-h-[38px] px-3.5 py-1.5 text-[13px]',
    'md' => 'min-h-[44px] md:min-h-[40px] px-4 py-2 text-[15px] md:text-sm',
    'lg' => 'min-h-[48px] px-5 py-2.5 text-[15px]',
];

$classes = 'inline-flex items-center justify-center gap-2 font-medium rounded-md transition-colors duration-150 disabled:bg-line disabled:text-ink-muted disabled:border-line disabled:cursor-not-allowed '
    .($variants[$variant] ?? $variants['primary']).' '
    .($sizes[$size] ?? $sizes['md']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
