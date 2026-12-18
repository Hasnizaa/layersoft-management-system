@props([
    'responsive' => true,
    'sticky' => true,
])

<x-card :padding="false" :overflow="false" {{ $attributes }}>
    <div class="overflow-x-auto lg:overflow-visible">
        <table @class(['min-w-full divide-y divide-gray-200 text-sm', 'responsive-table' => $responsive])>
            @isset($head)
                <thead @class([
                    'bg-gray-50/95 text-left text-xs font-semibold uppercase tracking-wider text-ink backdrop-blur',
                    'sticky top-16 z-10' => $sticky,
                ])>
                    {{ $head }}
                </thead>
            @endisset

            <tbody class="divide-y divide-gray-200 bg-white [&>tr]:transition-colors [&>tr:hover]:bg-gray-50/60">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-gray-200 bg-gray-50/50 px-4 py-3">
            {{ $footer }}
        </div>
    @endisset
</x-card>
