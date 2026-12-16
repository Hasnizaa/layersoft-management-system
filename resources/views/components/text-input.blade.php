@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-lg shadow-sm text-gray-900 placeholder:text-gray-400']) }}>
