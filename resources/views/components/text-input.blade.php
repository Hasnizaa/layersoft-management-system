@props(['disabled' => false, 'error' => false])

<input
    @disabled($disabled)
    @if ($error) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => 'rounded-control border-gray-300 bg-white text-gray-900 shadow-sm placeholder:text-gray-400 transition-ui focus:border-brand-500 focus:ring-brand-500 disabled:bg-gray-50 disabled:text-gray-500 '.($error ? 'border-danger focus:border-danger focus:ring-danger' : '')]) }}
>
