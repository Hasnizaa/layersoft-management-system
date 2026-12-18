<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-[2.75rem] items-center justify-center rounded-control border border-transparent bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-ui hover:bg-brand-600 focus:bg-brand-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 active:bg-brand-700 sm:min-h-0']) }}>
    {{ $slot }}
</button>
