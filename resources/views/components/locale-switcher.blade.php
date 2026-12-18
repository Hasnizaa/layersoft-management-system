@php
    $currentLocale = app()->getLocale();
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center rounded-control border border-gray-200/80 bg-gray-50 p-0.5 text-xs font-semibold']) }} role="group" aria-label="{{ __('Language') }}">
    <form method="POST" action="{{ route('locale.update') }}" class="inline">
        @csrf
        <input type="hidden" name="locale" value="ms">
        <button
            type="submit"
            class="px-2.5 py-1.5 rounded-lg transition {{ $currentLocale === 'ms' ? 'bg-brand-500 text-white shadow-xs' : 'text-ink hover:text-gray-900' }}"
            aria-pressed="{{ $currentLocale === 'ms' ? 'true' : 'false' }}"
        >
            BM
        </button>
    </form>
    <span class="text-gray-300 select-none px-0.5">|</span>
    <form method="POST" action="{{ route('locale.update') }}" class="inline">
        @csrf
        <input type="hidden" name="locale" value="en">
        <button
            type="submit"
            class="px-2.5 py-1.5 rounded-lg transition {{ $currentLocale === 'en' ? 'bg-brand-500 text-white shadow-xs' : 'text-ink hover:text-gray-900' }}"
            aria-pressed="{{ $currentLocale === 'en' ? 'true' : 'false' }}"
        >
            EN
        </button>
    </form>
</div>
