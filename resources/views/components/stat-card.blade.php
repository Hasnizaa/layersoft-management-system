@props([
    'label',
    'value',
    'icon' => 'dot',
    'tone' => 'brand',
    'href' => null,
    'hint' => null,
])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600 ring-brand-100',
        'success' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'warning' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'danger' => 'bg-rose-50 text-rose-600 ring-rose-100',
        'info' => 'bg-blue-50 text-blue-600 ring-blue-100',
        'neutral' => 'bg-gray-100 text-gray-600 ring-gray-200',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group block h-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 rounded-card']) }}>
    <x-card class="h-full transition-ui group-hover:-translate-y-0.5 group-hover:shadow-card">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate text-xs font-semibold uppercase tracking-wide text-muted">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $value }}</p>
                @if ($hint)
                    <p class="mt-1 text-xs text-ink">{{ $hint }}</p>
                @endif
            </div>
            <span @class(['inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1', $tones[$tone] ?? $tones['brand']])>
                <x-nav-icon :name="$icon" class="h-5 w-5" />
            </span>
        </div>

        @isset($footer)
            <div class="mt-4 border-t border-gray-100 pt-3 text-xs">
                {{ $footer }}
            </div>
        @endisset
    </x-card>
</{{ $tag }}>
