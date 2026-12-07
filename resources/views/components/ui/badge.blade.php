@props([
    'tone' => 'neutral',
    'icon' => null,
])

@php
$tones = [
    'success' => 'bg-semantic-success-bg text-semantic-success-text border-semantic-success-border',
    'warning' => 'bg-semantic-warning-bg text-semantic-warning-text border-semantic-warning-border',
    'danger' => 'bg-semantic-danger-bg text-semantic-danger-text border-semantic-danger-border',
    'info' => 'bg-semantic-info-bg text-semantic-info-text border-semantic-info-border',
    'mist' => 'bg-brand-mist text-brand-forest border-line',
    'neutral' => 'bg-surface-alt text-ink-muted border-line',
    'paddy' => 'bg-brand-paddy-soft text-ink border-semantic-warning-border',
];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded border '.($tones[$tone] ?? $tones['neutral'])]) }}>
    @if($icon)
        <x-ui.icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />
    @endif
    {{ $slot }}
</span>
