<x-card :padding="false" {{ $attributes }}>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            @isset($head)
                <thead class="bg-gray-50/80 text-left text-xs font-semibold uppercase tracking-wider text-ink">
                    {{ $head }}
                </thead>
            @endisset

            <tbody class="divide-y divide-gray-200 bg-white">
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
