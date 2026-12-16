@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6']) }}>
    <div>
        <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 text-sm text-ink">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
