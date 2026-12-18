@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-gray-700']) }}>
    {{ $value ?? $slot }}
    @if ($required)
        <span class="text-brand-500" aria-hidden="true">*</span>
    @endif
</label>
