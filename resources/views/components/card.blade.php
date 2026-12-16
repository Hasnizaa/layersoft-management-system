@props([
    'padding' => true,
    'overflow' => true,
])

<div {{ $attributes->merge([
    'class' => 'bg-white rounded-xl border border-gray-200/80 shadow-sm'
        . ($overflow ? ' overflow-hidden' : '')
        . ($padding ? ' p-6' : ''),
]) }}>
    {{ $slot }}
</div>
