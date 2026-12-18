@props([
    'name' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'error' => null,
    'help' => null,
    'disabled' => false,
    'required' => false,
])

@php
    $selectId = $attributes->get('id') ?? ($name ? 'select-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name) : null);
    $errorMessage = $error ?? ($name && isset($errors) ? $errors->first($name) : null);
    $current = $name ? old($name, $selected) : $selected;
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-brand-500" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select
        @if ($selectId) id="{{ $selectId }}" @endif
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        @disabled($disabled)
        @if ($errorMessage) aria-invalid="true" @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-control border-gray-300 bg-white text-sm text-gray-900 shadow-sm transition-ui focus:border-brand-500 focus:ring-brand-500 disabled:bg-gray-50 disabled:text-gray-500 '
                .($errorMessage ? 'border-danger focus:border-danger focus:ring-danger' : ''),
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($errorMessage)
        <p class="text-xs font-medium text-danger">{{ $errorMessage }}</p>
    @elseif ($help)
        <p class="text-xs text-muted">{{ $help }}</p>
    @endif
</div>
