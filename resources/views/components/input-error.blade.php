@props(['messages' => []])

@if ($messages)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-red-200 bg-red-50/80 px-3 py-2 text-sm text-red-700']) }}>
        <ul class="space-y-0.5">
            @foreach ((array) $messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
