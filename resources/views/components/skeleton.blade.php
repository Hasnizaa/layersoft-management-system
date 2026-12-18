@props([
    'width' => '100%',
    'height' => '1rem',
    'rounded' => 'rounded-md',
])

<div
    {{ $attributes->merge(['class' => 'skeleton '.$rounded]) }}
    style="width: {{ $width }}; height: {{ $height }};"
    aria-hidden="true"
></div>
