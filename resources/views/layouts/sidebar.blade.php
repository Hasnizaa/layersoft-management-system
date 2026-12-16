@php
    $authUser = Auth::user();
    $navGroups = app(\App\Services\NavigationService::class)->forUser($authUser);
@endphp

<!-- Mobile Backdrop -->
<div
    x-show="sidebarOpen"
    x-transition:enter="transition-opacity ease-linear duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-linear duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-black/50 lg:hidden"
    style="display: none;"
></div>

<!-- Sidebar -->
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-white transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 shrink-0"
>
    <!-- Logo -->
    <div class="flex h-16 items-center justify-between px-4 border-b border-white/10">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-xl bg-white px-3 py-1.5 shadow-sm">
            <img
                src="{{ asset('images/layersoft-logo.png') }}"
                alt="Layersoft"
                class="h-7 w-auto object-contain"
            />
        </a>
        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-lg p-1.5 text-gray-400 hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="{{ __('header.close_menu') }}"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigasi -->
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        <!-- Dashboard (di luar kumpulan) -->
        <div class="space-y-1">
            @php $isDashboard = request()->routeIs('dashboard'); @endphp
            <a
                href="{{ route('dashboard') }}"
                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isDashboard ? 'bg-brand-500 text-white shadow-sm' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}"
            >
                <x-nav-icon name="home" />
                <span>{{ __('nav.dashboard') }}</span>
            </a>
        </div>

        <!-- Kumpulan Navigasi dari config/navigation.php -->
        @foreach ($navGroups as $group)
            <div @class(['pt-4 border-t border-white/10' => $group['key'] === 'admin'])>
                <p class="px-3.5 mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    {{ __($group['label']) }}
                </p>
                <div class="space-y-1">
                    @foreach ($group['items'] as $item)
                        @php
                            $patterns = $item['active_routes'] ?? [$item['route']];
                            $isActive = request()->routeIs(...$patterns);
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-brand-500 text-white shadow-sm' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}"
                        >
                            <x-nav-icon :name="$item['icon'] ?? 'dot'" />
                            <span>{{ __($item['label']) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <!-- Footer Role -->
    <div class="border-t border-white/10 px-4 py-3.5 text-xs text-gray-400">
        <div class="font-medium text-gray-200 truncate">{{ $authUser->name }}</div>
        <div class="mt-0.5 flex items-center gap-1.5">
            <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
            <span>{{ $authUser->is_admin ? __('role.system_admin') : __('role.staff') }}</span>
        </div>
    </div>
</aside>
