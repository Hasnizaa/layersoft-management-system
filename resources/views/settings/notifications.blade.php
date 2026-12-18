<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('notifications.settings.title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('notifications.settings.title')"
        :subtitle="__('notifications.settings.subtitle')"
    />

    @if (session('status'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3500)"
            x-show="show"
            x-transition
            class="fixed bottom-5 right-5 z-50 flex items-center gap-2.5 rounded-xl bg-gray-900 px-4 py-3 text-sm font-medium text-white shadow-lg"
        >
            <svg class="h-5 w-5 text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (empty($groups))
        <x-card class="py-12 text-center">
            <p class="text-sm text-ink">{{ __('notifications.settings.empty') }}</p>
        </x-card>
    @else
        <form method="POST" action="{{ route('settings.notifications.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            @foreach ($groups as $groupKey => $events)
                <x-card>
                    <x-slot name="header">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                <x-notification-icon :module="$groupKey" />
                            </span>
                            <h2 class="text-sm font-semibold text-gray-900">
                                {{ __($groupMeta[$groupKey]['label_key'] ?? 'notifications.groups.'.$groupKey) }}
                            </h2>
                        </div>
                    </x-slot>

                    <div class="divide-y divide-gray-100">
                        @foreach ($events as $event)
                            <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="flex items-center gap-1.5 text-sm font-medium text-gray-900">
                                        {{ __($event['label_key']) }}
                                        @if ($event['locked'])
                                            <span title="{{ __('notifications.settings.locked') }}" class="text-amber-500">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                                </svg>
                                            </span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-ink">{{ __($event['description_key']) }}</p>
                                    @if ($event['locked'])
                                        <p class="mt-1 text-xs text-amber-600">{{ __('notifications.settings.locked_help') }}</p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-5">
                                    <label class="inline-flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="events[{{ $event['key'] }}][via_database]"
                                            value="1"
                                            class="peer sr-only"
                                            @checked($event['via_database'])
                                            @disabled($event['locked'])
                                        >
                                        <span class="relative h-5 w-9 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:bg-brand-500 peer-checked:after:translate-x-4 peer-disabled:opacity-40"></span>
                                        <span class="text-xs font-medium text-ink">{{ __('notifications.settings.in_app') }}</span>
                                    </label>

                                    <label class="inline-flex cursor-pointer items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="events[{{ $event['key'] }}][via_mail]"
                                            value="1"
                                            class="peer sr-only"
                                            @checked($event['via_mail'])
                                            @disabled($event['locked'])
                                        >
                                        <span class="relative h-5 w-9 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:bg-brand-500 peer-checked:after:translate-x-4 peer-disabled:opacity-40"></span>
                                        <span class="text-xs font-medium text-ink">{{ __('notifications.settings.email') }}</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endforeach

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-button variant="primary" type="submit">{{ __('notifications.settings.save') }}</x-button>
            </div>
        </form>

        <form method="POST" action="{{ route('settings.notifications.reset') }}" class="pt-1">
            @csrf
            <button type="submit" class="text-sm font-medium text-brand-600 hover:text-brand-700">
                {{ __('notifications.settings.restore_defaults') }}
            </button>
        </form>
    @endif
</x-app-layout>
