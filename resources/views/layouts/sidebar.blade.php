@php
    $authUser = Auth::user();
    $navGroups = app(\App\Services\NavigationService::class)->forUser($authUser);
    $nameParts = preg_split('/\s+/', trim($authUser->name)) ?: [];
    $initials = collect($nameParts)->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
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
    x-data="{
        collapsed: false,
        groups: {},
        init() {
            try {
                this.collapsed = localStorage.getItem('layersoft.sidebar.collapsed') === '1';
                this.groups = JSON.parse(localStorage.getItem('layersoft.sidebar.groups') || '{}') || {};
            } catch (e) {
                this.collapsed = false;
                this.groups = {};
            }
        },
        toggleCollapsed() {
            this.collapsed = ! this.collapsed;
            try { localStorage.setItem('layersoft.sidebar.collapsed', this.collapsed ? '1' : '0'); } catch (e) {}
        },
        groupOpen(key) { return this.groups[key] !== false; },
        toggleGroup(key) {
            this.groups[key] = ! this.groupOpen(key);
            try { localStorage.setItem('layersoft.sidebar.groups', JSON.stringify(this.groups)); } catch (e) {}
        }
    }"
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-20' : 'lg:w-64']"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-white transition-all duration-200 ease-in-out lg:static lg:translate-x-0 shrink-0"
>
    <!-- Logo -->
    <div class="flex h-16 items-center justify-between gap-2 border-b border-white/10 px-3">
        <a href="{{ route('dashboard') }}" class="inline-flex min-w-0 items-center rounded-xl bg-white px-3 py-1.5 shadow-sm transition-all" :class="collapsed ? 'lg:px-2' : 'lg:px-3'">
            <img
                src="{{ asset('images/layersoft-logo.png') }}"
                alt="Layersoft"
                class="h-7 w-auto max-w-full object-contain"
            />
        </a>

        <button
            type="button"
            @click="toggleCollapsed()"
            class="hidden h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition-ui hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white lg:inline-flex"
            :aria-label="collapsed ? @js(__('sidebar.expand')) : @js(__('sidebar.collapse'))"
            :title="collapsed ? @js(__('sidebar.expand')) : @js(__('sidebar.collapse'))"
        >
            <svg class="h-4 w-4 transition-transform duration-200" :class="collapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
        </button>

        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-lg p-1.5 text-gray-400 transition-ui hover:bg-white/10 hover:text-white lg:hidden"
            aria-label="{{ __('header.close_menu') }}"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigasi -->
    <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="{{ __('nav.main_navigation') }}">
        <!-- Dashboard (di luar kumpulan) -->
        <div class="mb-4 space-y-1">
            <x-sidebar-link
                :href="route('dashboard')"
                :label="__('nav.dashboard')"
                icon="home"
                :active="request()->routeIs('dashboard')"
            />
        </div>

        <!-- Kumpulan Navigasi dari config/navigation.php -->
        <div class="space-y-4">
            @foreach ($navGroups as $group)
                <div @class(['border-t border-white/10 pt-4' => ! $loop->first])>
                    <button
                        type="button"
                        @click="toggleGroup(@js($group['key']))"
                        class="flex w-full items-center justify-between rounded-lg px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400 transition-ui hover:text-gray-200"
                    >
                        <span x-show="!collapsed">{{ __($group['label']) }}</span>
                        <svg
                            x-show="!collapsed"
                            class="h-3.5 w-3.5 transition-transform duration-200"
                            :class="groupOpen(@js($group['key'])) ? '' : '-rotate-90'"
                            fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                        <span x-cloak x-show="collapsed" class="mx-auto h-px w-6 bg-white/10" aria-hidden="true"></span>
                    </button>

                    <div x-show="groupOpen(@js($group['key']))" class="mt-1 space-y-1">
                        @foreach ($group['items'] as $item)
                            @php
                                $patterns = $item['active_routes'] ?? [$item['route']];
                                $isActive = request()->routeIs(...$patterns);
                            @endphp
                            <x-sidebar-link
                                :href="route($item['route'])"
                                :label="__($item['label'])"
                                :icon="$item['icon'] ?? 'dot'"
                                :active="$isActive"
                                :badge="$item['badge_count'] ?? 0"
                            />
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </nav>

    <!-- Footer Role -->
    <div class="border-t border-white/10 px-4 py-3.5 text-xs text-gray-400">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-[11px] font-bold text-white">
                {{ $initials ?: 'U' }}
            </span>
            <div x-show="!collapsed" class="min-w-0">
                <div class="truncate font-medium text-gray-200">{{ $authUser->name }}</div>
                <div class="mt-0.5 flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>
                    <span>{{ $authUser->is_admin ? __('role.system_admin') : __('role.staff') }}</span>
                </div>
            </div>
        </div>
    </div>
</aside>
