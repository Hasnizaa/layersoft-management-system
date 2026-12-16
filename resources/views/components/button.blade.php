@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
])

@php
    $variants = [
        'primary' => 'bg-brand-500 text-white border-transparent hover:bg-brand-600 focus:ring-brand-500 shadow-sm',
        'secondary' => 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 focus:ring-brand-500 shadow-sm',
        'danger' => 'bg-rose-600 text-white border-transparent hover:bg-rose-700 focus:ring-rose-500 shadow-sm',
        'danger-soft' => 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100 focus:ring-rose-500',
        'success-soft' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 focus:ring-emerald-500',
    ];

    $sizes = [
        'xs' => 'px-2.5 py-1 text-xs rounded-md',
        'sm' => 'px-3 py-1.5 text-sm rounded-lg',
        'md' => 'px-4 py-2.5 text-sm rounded-lg',
        'lg' => 'px-5 py-3 text-base rounded-xl',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 border font-medium transition ease-in-out duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
