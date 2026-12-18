<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-control border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-ui hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:opacity-25 sm:min-h-0']) }}>
    {{ $slot }}
</button>
