<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-control border border-transparent bg-red-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition-ui hover:bg-red-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 active:bg-red-700 sm:min-h-0']) }}>
    {{ $slot }}
</button>
