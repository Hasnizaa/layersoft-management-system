@props(['messages'])

@if ($messages)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-brand-200 bg-brand-50/70 px-3 py-2 text-sm text-brand-700']) }}>
        <ul class="space-y-0.5">
            @foreach ((array) $messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
