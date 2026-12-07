@props([
    'name',
    'label',
    'value' => null,
    'rows' => 4,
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
    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'w-full rounded border px-3 py-2.5 text-base md:text-[15px] text-ink transition-colors duration-150 focus:outline-none '
                .($hasError
                    ? 'border-semantic-danger-text bg-[#FFFDFD]'
                    : 'border-line-strong bg-white focus:border-brand-green focus:ring-3 focus:ring-brand-mist')
        ]) }}
    >{{ old($name, $value) }}</textarea>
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
