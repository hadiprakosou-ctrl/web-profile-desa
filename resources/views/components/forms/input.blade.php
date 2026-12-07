@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'helper' => null,
])

@php
$inputId = $attributes->get('id') ?? 'field_'.str_replace(['.', '[', ']'], '_', $name);
$hasError = $errors->has($name);
@endphp

<div>
    <label for="{{ $inputId }}" class="mb-1.5 block text-sm font-medium text-ink">
        {{ $label }}@if($required) <span class="text-semantic-danger-text" aria-hidden="true">*</span>@endif
    </label>
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full min-h-[44px] rounded border px-3 py-2 text-base md:text-[15px] text-ink transition-colors duration-150 focus:outline-none '
                .($hasError
                    ? 'border-semantic-danger-text bg-[#FFFDFD] focus:border-semantic-danger-text'
                    : 'border-line-strong bg-white focus:border-brand-green focus:ring-3 focus:ring-brand-mist')
        ]) }}
    >
    @if($helper && !$hasError)
        <p class="mt-1 text-xs text-ink-muted">{{ $helper }}</p>
    @endif
    @error($name)
        <p class="mt-1 flex items-center gap-1 text-[13px] text-semantic-danger-text">
            <x-ui.icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
