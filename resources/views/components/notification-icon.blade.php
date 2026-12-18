@props(['module' => null, 'name' => null])

@php
    $groupIcons = collect(config('notifications.groups', []))
        ->map(fn (array $group): ?string => $group['icon'] ?? null);
    $icon = $name ?: ($module ? ($groupIcons[$module] ?? 'bell') : 'bell');
    $known = ['calendar-days', 'receipt', 'document-text', 'view-columns', 'chat-bubble'];
@endphp

@if (in_array($icon, $known, true))
    <x-nav-icon :name="$icon" {{ $attributes }} />
@else
    <svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
    </svg>
@endif
