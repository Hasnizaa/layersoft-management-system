<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Layersoft Support</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @isset($head)
            {{ $head }}
        @endisset
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-[#F6F6F8] min-h-screen flex flex-col justify-between">
        <!-- Header Nipis -->
        <header class="w-full bg-white border-b border-gray-200/80 shadow-xs">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
                <a href="{{ route('helpdesk.public.create') }}" class="inline-flex items-center gap-3">
                    <img
                        src="{{ asset('images/layersoft-logo.png') }}"
                        alt="Layersoft Solution (M) Sdn Bhd"
                        class="h-10 w-auto object-contain"
                    />
                    <span class="font-semibold text-lg text-gray-800 tracking-tight hidden sm:inline">Layersoft Support</span>
                </a>
                <div>
                    <x-locale-switcher />
                </div>
            </div>
        </header>

        <!-- Kandungan Utama (Kad Lebar) -->
        <main class="page-enter flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12">
            {{ $slot }}
        </main>

        <!-- Footer Kecil -->
        <footer class="w-full bg-white border-t border-gray-200/80 py-6 text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} {{ config('company.name') }}
        </footer>
    </body>
</html>
