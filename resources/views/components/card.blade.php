@props([
    'padding' => true,
    'overflow' => true,
])

<div {{ $attributes->merge([
    'class' => 'bg-white rounded-card border border-gray-200/80 shadow-soft'
        .($overflow ? ' overflow-hidden' : '')
        .($padding ? ' p-6' : ''),
]) }}>
    @isset($header)
        <div @class([
            'border-b border-gray-100 bg-gray-50/50' => true,
            '-mx-6 -mt-6 mb-5 px-6 py-4' => $padding,
            'px-6 py-4' => ! $padding,
        ])>
            {{ $header }}
        </div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div @class([
            'border-t border-gray-100 bg-gray-50/50' => true,
            '-mx-6 -mb-6 mt-5 px-6 py-4' => $padding,
            'px-6 py-4' => ! $padding,
        ])>
            {{ $footer }}
        </div>
    @endisset
</div>
