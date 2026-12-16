@props([
    'name',
    'colors' => [],
    'selected' => null,
    'label' => null,
])

@php
    $current = \App\Services\ColorService::selected($selected, $colors);
    $labelText = $label ?? __('projects.board_color');
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}
     x-data="{ value: @js($current) }"
     role="radiogroup"
     aria-label="{{ $labelText }}">
    @foreach($colors as $key => $color)
        @php
            $hex = \App\Services\ColorService::hex($color);
            $tooltip = __($color['label_key'] ?? 'projects.color.'.$key);
        @endphp
        <label class="relative inline-flex cursor-pointer rounded-lg focus-within:ring-2 focus-within:ring-brand-500 focus-within:ring-offset-2"
               title="{{ $tooltip }}">
            {{-- Radio tersembunyi mengekalkan akses papan kekunci dan nama medan borang. --}}
            <input type="radio"
                   name="{{ $name }}"
                   value="{{ $key }}"
                   class="peer sr-only"
                   x-model="value"
                   aria-label="{{ $tooltip }}"
                   @checked($current === $key)>
            <span class="flex h-9 w-9 items-center justify-center rounded-lg ring-1 ring-black/10 transition"
                  :class="value === @js($key) ? 'ring-2 ring-brand-500 ring-offset-2' : 'hover:ring-brand-300'"
                  style="background-color: {{ $hex }};">
                <svg x-show="value === @js($key)" x-cloak class="h-5 w-5" style="color: {{ \App\Services\ColorService::textHex($hex) }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                </svg>
            </span>
        </label>
    @endforeach
</div>
