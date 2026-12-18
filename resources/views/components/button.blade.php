@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
    'loading' => false,
])

@php
    $variants = [
        'primary' => 'bg-brand-500 text-white border-transparent hover:bg-brand-600 active:bg-brand-700 focus-visible:ring-brand-500 shadow-sm',
        'secondary' => 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 active:bg-gray-100 focus-visible:ring-brand-500 shadow-sm',
        'ghost' => 'bg-transparent text-gray-700 border-transparent hover:bg-gray-100 active:bg-gray-200 focus-visible:ring-brand-500',
        'danger' => 'bg-danger text-white border-transparent hover:bg-red-700 active:bg-red-800 focus-visible:ring-danger shadow-sm',
        'danger-soft' => 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100 active:bg-red-200 focus-visible:ring-danger',
        'success-soft' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100 active:bg-emerald-200 focus-visible:ring-success',
        'link' => 'bg-transparent text-brand-600 border-transparent hover:text-brand-700 hover:underline underline-offset-2 focus-visible:ring-brand-500',
    ];

    $sizes = [
        'xs' => 'px-2.5 py-1 text-xs rounded-md',
        'sm' => 'px-3 py-1.5 text-sm rounded-lg',
        'md' => 'px-4 py-2.5 text-sm rounded-control',
        'lg' => 'px-5 py-3 text-base rounded-xl',
    ];

    $classes = 'btn inline-flex min-h-[2.75rem] items-center justify-center gap-2 border font-semibold transition-ui focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-0 '
        .($variants[$variant] ?? $variants['primary']).' '
        .($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @if ($loading) data-loading="true" @endif>
        <span class="btn-label inline-flex items-center gap-2">{{ $slot }}</span>
        <svg class="btn-spinner spinner h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
        </svg>
    </button>
@endif
