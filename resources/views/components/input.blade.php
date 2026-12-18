@props([
    'name' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'error' => null,
    'help' => null,
    'disabled' => false,
    'required' => false,
])

@php
    $inputId = $attributes->get('id') ?? ($name ? 'input-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name) : null);
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $currentValue = $name ? old($name, $value) : $value;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-brand-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        @if ($inputId) id="{{ $inputId }}" @endif
        @if ($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        value="{{ $currentValue }}"
        @if ($required) required @endif
        @disabled($disabled)
        @if ($errorMessage) aria-invalid="true" @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-control border-gray-300 bg-white text-sm text-gray-900 shadow-sm placeholder:text-gray-400 transition-ui focus:border-brand-500 focus:ring-brand-500 disabled:bg-gray-50 disabled:text-gray-500 '
                .($errorMessage ? 'border-danger focus:border-danger focus:ring-danger' : ''),
        ]) }}
    >

    @if ($errorMessage)
        <p class="text-xs font-medium text-danger">{{ $errorMessage }}</p>
    @elseif ($help)
        <p class="text-xs text-muted">{{ $help }}</p>
    @endif
</div>
