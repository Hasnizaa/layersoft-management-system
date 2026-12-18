@props([
    'status' => 'neutral',
    'dot' => false,
])

@php
    $styles = [
        'pending' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'draft' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'issued' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'void' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'inactive' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'info' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'superseded' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-500/20',
        'neutral' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '
        .($styles[$status] ?? $styles['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    @endif
    {{ $slot }}
</span>
