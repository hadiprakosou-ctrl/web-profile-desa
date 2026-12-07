@props([
    'tone' => 'info',
    'title' => null,
])

@php
$styles = [
    'success' => 'bg-semantic-success-bg text-semantic-success-text border-semantic-success-border',
    'warning' => 'bg-semantic-warning-bg text-semantic-warning-text border-semantic-warning-border',
    'danger' => 'bg-semantic-danger-bg text-semantic-danger-text border-semantic-danger-border',
    'info' => 'bg-semantic-info-bg text-semantic-info-text border-semantic-info-border',
];
$icons = [
    'success' => 'check-circle',
    'warning' => 'alert-circle',
    'danger' => 'x-circle',
    'info' => 'info',
];
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'flex items-start gap-3 p-4 rounded-md border text-sm '.($styles[$tone] ?? $styles['info'])]) }}>
    <x-ui.icon :name="$icons[$tone] ?? 'info'" class="w-5 h-5 shrink-0 mt-0.5" />
    <div class="min-w-0 flex-1">
        @if($title)
            <p class="font-semibold mb-0.5">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
