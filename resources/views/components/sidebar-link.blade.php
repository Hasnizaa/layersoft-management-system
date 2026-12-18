@props([
    'href',
    'label',
    'icon' => 'dot',
    'active' => false,
    'badge' => 0,
])

<a
    href="{{ $href }}"
    @class([
        'group relative flex min-h-[2.75rem] items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-ui',
        'bg-brand-500 text-white shadow-sm' => $active,
        'text-gray-300 hover:bg-white/10 hover:text-white' => ! $active,
    ])
    :class="collapsed ? 'lg:justify-center lg:px-2' : ''"
    @if ($active) aria-current="page" @endif
>
    <span class="absolute left-0 top-1/2 h-5 -translate-y-1/2 rounded-r-full bg-white/80 transition-all duration-200 {{ $active ? 'w-1' : 'w-0' }}" aria-hidden="true"></span>

    <x-nav-icon :name="$icon" class="h-5 w-5 shrink-0" />

    <span x-show="!collapsed" class="truncate">{{ $label }}</span>

    @if ($badge > 0)
        <span x-show="!collapsed" class="ms-auto inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold text-white">
            {{ $badge > 99 ? '99+' : $badge }}
        </span>
        <span x-cloak x-show="collapsed" class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-brand-400" aria-hidden="true"></span>
    @endif

    <span
        x-cloak
        x-show="collapsed"
        class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-gray-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg group-hover:block"
    >
        {{ $label }}
    </span>
</a>
