@php
    $authUser = Auth::user();
    $nameParts = preg_split('/\s+/', trim($authUser->name)) ?: [];
    $initials = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $unreadNotifications = $authUser->unreadNotifications()->latest()->take(10)->get();
    $unreadCount = $authUser->unreadNotifications()->count();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Layersoft') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-surface text-gray-900">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
            @include('layouts.sidebar')

            <div class="flex-1 flex flex-col min-w-0">
                <!-- Header Atas -->
                <header class="sticky top-0 z-20 flex h-16 items-center justify-between bg-white border-b border-gray-200/80 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="inline-flex items-center justify-center rounded-lg p-2 text-ink hover:bg-gray-100 hover:text-gray-900 focus:outline-none lg:hidden"
                            aria-label="{{ __('header.open_menu') }}"
                        >
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        @isset($header)
                            <div class="truncate">
                                {{ $header }}
                            </div>
                        @endisset
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <!-- Penukar Bahasa BM | EN -->
                        <x-locale-switcher />

                        <!-- Ikon Loceng Notifikasi -->
                        <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                            <button
                                type="button"
                                @click="notifOpen = !notifOpen"
                                class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200/80 bg-white text-ink hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                                aria-label="{{ __('header.notifications') }}"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                                @if ($unreadCount > 0)
                                    <span class="absolute -top-1 -right-1 inline-flex min-w-[1.25rem] h-5 items-center justify-center rounded-full bg-brand-500 px-1 text-[11px] font-bold text-white">
                                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                    </span>
                                @endif
                            </button>

                            <div
                                x-show="notifOpen"
                                x-transition
                                class="absolute right-0 mt-2 w-80 origin-top-right rounded-xl bg-white shadow-lg ring-1 ring-black/5 border border-gray-100 overflow-hidden z-30"
                                style="display: none;"
                            >
                                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 bg-gray-50/70">
                                    <span class="text-sm font-semibold text-gray-900">{{ __('header.notifications') }} ({{ $unreadCount }})</span>
                                    @if ($unreadCount > 0)
                                        <form method="POST" action="{{ route('notifications.read-all') }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                                                {{ __('header.mark_all_read') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                    @forelse ($unreadNotifications as $notification)
                                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                            @csrf
                                            <button type="submit" class="w-full text-left px-4 py-3 hover:bg-gray-50 transition">
                                                <p class="text-xs font-semibold text-gray-900">
                                                    {{ $notification->data['title'] ?? __('header.notifications') }}
                                                </p>
                                                <p class="mt-0.5 text-xs text-ink">
                                                    {{ $notification->data['message'] ?? '' }}
                                                </p>
                                                <p class="mt-1 text-[11px] text-muted">
                                                    {{ $notification->created_at->diffForHumans() }}
                                                </p>
                                            </button>
                                        </form>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-ink">
                                            {{ __('header.no_unread_notifications') }}
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- User Dropdown -->
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button
                                type="button"
                                @click="open = !open"
                                class="inline-flex items-center gap-2.5 rounded-xl border border-gray-200/80 bg-white px-2.5 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                            >
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-600 border border-brand-200">
                                    {{ $initials ?: 'U' }}
                                </span>
                                <span class="hidden sm:inline max-w-[160px] truncate text-gray-900 font-medium">
                                    {{ $authUser->name }}
                                </span>
                                <svg class="h-4 w-4 text-muted transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl bg-white shadow-lg ring-1 ring-black/5 border border-gray-100 divide-y divide-gray-100 focus:outline-none z-30"
                                style="display: none;"
                            >
                                <div class="px-4 py-3">
                                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $authUser->name }}</p>
                                    <p class="text-xs text-ink truncate">{{ $authUser->is_admin ? __('role.admin') : __('role.staff') }}</p>
                                </div>

                                <div class="py-1">
                                    <a
                                        href="{{ route('profile.edit') }}"
                                        class="flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-brand-600 transition"
                                    >
                                        <svg class="h-4 w-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                        </svg>
                                        <span>{{ __('header.profile') }}</span>
                                    </a>
                                </div>

                                <div class="py-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-sm text-brand-600 hover:bg-brand-50 transition"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                            </svg>
                                            <span>{{ __('header.logout') }}</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Kandungan Utama -->
                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    @if (session('status'))
                        <div class="mb-6 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
