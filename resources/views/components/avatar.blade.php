@props([
    'name' => '',
    'src' => null,
    'size' => 'md',
    'status' => null,
])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $sizes = [
        'xs' => 'h-6 w-6 text-[10px]',
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-9 w-9 text-xs',
        'lg' => 'h-11 w-11 text-sm',
        'xl' => 'h-14 w-14 text-base',
    ];
@endphp

<span class="relative inline-flex shrink-0">
    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $name }}"
            {{ $attributes->merge(['class' => 'rounded-full object-cover ring-1 ring-gray-200 '.($sizes[$size] ?? $sizes['md'])]) }}
        >
    @else
        <span {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-brand-50 font-bold text-brand-700 ring-1 ring-brand-200 '.($sizes[$size] ?? $sizes['md'])]) }}>
            {{ $initials ?: '?' }}
        </span>
    @endif

    @if ($status === 'online')
        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-emerald-500" aria-hidden="true"></span>
    @elseif ($status === 'offline')
        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-gray-400" aria-hidden="true"></span>
    @endif
</span>
