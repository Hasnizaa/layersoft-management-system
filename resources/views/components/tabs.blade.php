@props([
    'tabs' => [],
    'active' => null,
    'variant' => 'pill',
])

@php
    $active = $active ?? array_key_first($tabs);
    $hasLinks = collect($tabs)->contains(fn ($tab): bool => is_array($tab) && ! empty($tab['href']));

    $base = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition-ui focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500';
    $variants = [
        'pill' => 'bg-transparent text-ink hover:text-gray-900',
        'underline' => 'rounded-none border-b-2 border-transparent px-1 pb-3 text-ink hover:text-gray-900',
    ];
@endphp

<div
    @if (! $hasLinks) x-data="{ tab: @js($active) }" @endif
    {{ $attributes->merge(['class' => $variant === 'pill' ? 'flex flex-wrap items-center gap-1 rounded-control bg-gray-100 p-1' : 'flex flex-wrap items-center gap-5 border-b border-gray-200']) }}
    role="tablist"
>
    @foreach ($tabs as $key => $tab)
        @php
            $label = is_array($tab) ? ($tab['label'] ?? $key) : $tab;
            $href = is_array($tab) ? ($tab['href'] ?? null) : null;
            $isActive = $href
                ? (is_array($tab) && ($tab['active'] ?? false))
                : ($key === $active);
            $activeClasses = $variant === 'underline'
                ? 'border-brand-500 text-brand-600'
                : 'bg-white text-gray-900 shadow-sm';
        @endphp

        @if ($href)
            <a href="{{ $href }}" role="tab" aria-selected="{{ $isActive ? 'true' : 'false' }}" @class([$base, $variants[$variant] ?? $variants['pill'], $activeClasses => $isActive])>
                {{ $label }}
            </a>
        @else
            <button
                type="button"
                role="tab"
                @click="tab = @js($key)"
                :aria-selected="tab === @js($key) ? 'true' : 'false'"
                @class([$base, $variants[$variant] ?? $variants['pill']])
                :class="{ '{{ $activeClasses }}': tab === @js($key) }"
            >
                {{ $label }}
            </button>
        @endif
    @endforeach
</div>

@if (! empty($slot))
    {{ $slot }}
@endif
