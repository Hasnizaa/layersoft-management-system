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
        @isset($head)
            {{ $head }}
        @endisset
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-surface">
        <div class="min-h-screen flex flex-col lg:flex-row">
            <!-- Panel Kiri (Jenama) -->
            <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-gradient-to-br from-brand-500 via-brand-600 to-brand-800 text-white p-12 xl:p-16 flex-col justify-between">
                <!-- Corak Halus -->
                <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                    <div class="absolute -top-24 -right-24 h-96 w-96 rounded-full border border-white/15 bg-white/5"></div>
                    <div class="absolute -bottom-32 -left-24 h-[28rem] w-[28rem] rounded-full border border-white/10 bg-white/5"></div>
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-[36rem] w-[36rem] rounded-full border border-white/10"></div>
                    <svg class="absolute inset-0 h-full w-full opacity-[0.07]" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <pattern id="layersoft-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                                <path d="M 40 0 L 0 0 0 40" fill="none" stroke="white" stroke-width="1" />
                            </pattern>
                        </defs>
                        <rect width="100%" height="100%" fill="url(#layersoft-grid)" />
                    </svg>
                </div>

                <!-- Logo -->
                <div class="relative z-10">
                    <a href="/" class="inline-flex items-center rounded-2xl bg-white px-6 py-4 shadow-xl">
                        <img
                            src="{{ asset('images/layersoft-logo.png') }}"
                            alt="Layersoft Solution (M) Sdn Bhd"
                            class="h-11 w-auto object-contain"
                        />
                    </a>
                </div>

                <!-- Tajuk & Tagline -->
                <div class="relative z-10 max-w-lg space-y-5">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-white/95 backdrop-blur-sm">
                        {{ __('Internal Staff Portal') }}
                    </span>
                    <h2 class="text-4xl xl:text-5xl font-bold tracking-tight leading-tight">
                        Layersoft Management System
                    </h2>
                    <p class="text-lg text-white/90 leading-relaxed">
                        {{ __('One platform to manage your leave, claims, projects, and documents faster and more efficiently.') }}
                    </p>
                </div>

                <!-- Footer -->
                <div class="relative z-10 flex items-center justify-between gap-4 text-sm text-white/75 border-t border-white/15 pt-6">
                    <span class="min-w-0 truncate">&copy; {{ date('Y') }} {{ config('company.name') }}</span>
                    <span class="shrink-0">{{ __('All Rights Reserved') }}</span>
                </div>
            </div>

            <!-- Panel Kanan (Borang) -->
            <div class="relative flex-1 flex flex-col justify-center items-center px-4 py-10 sm:px-8 lg:px-12 bg-surface">
                <!-- Penukar Bahasa BM | EN -->
                <div class="w-full max-w-md flex justify-end mb-4 lg:absolute lg:top-6 lg:right-8 lg:w-auto lg:mb-0">
                    <x-locale-switcher />
                </div>
                <!-- Logo Mobile -->
                <div class="lg:hidden mb-8 text-center">
                    <a href="/" class="inline-flex items-center rounded-2xl bg-white px-5 py-3 shadow-sm border border-gray-200/80">
                        <img
                            src="{{ asset('images/layersoft-logo.png') }}"
                            alt="Layersoft Solution (M) Sdn Bhd"
                            class="h-10 w-auto object-contain"
                        />
                    </a>
                </div>

                <div class="page-enter w-full max-w-md rounded-card border border-gray-200/80 bg-white p-6 shadow-card sm:p-10">
                    {{ $slot }}
                </div>

                <p class="mt-8 text-center text-xs text-muted lg:hidden">
                    &copy; {{ date('Y') }} {{ config('company.name') }}
                </p>
            </div>
        </div>
    </body>
</html>
