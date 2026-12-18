<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('notifications.page.title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('notifications.page.title')"
        :subtitle="__('notifications.page.subtitle')"
    />

    <div class="space-y-4">
        <x-card class="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <x-tabs class="w-fit" :tabs="[
                    ['label' => __('notifications.page.filter_all'), 'href' => route('notifications.index', array_filter(['filter' => 'all', 'module' => $module ?: null])), 'active' => $filter === 'all'],
                    ['label' => __('notifications.page.filter_unread').($unreadCount > 0 ? ' ('.$unreadCount.')' : ''), 'href' => route('notifications.index', array_filter(['filter' => 'unread', 'module' => $module ?: null])), 'active' => $filter === 'unread'],
                ]" />

                <form method="GET" action="{{ route('notifications.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    <label for="module-filter" class="text-xs font-medium text-ink">{{ __('notifications.page.filter_module') }}</label>
                    <select id="module-filter" name="module" onchange="this.form.submit()" class="rounded-xl border-gray-200 text-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('notifications.page.filter_all') }}</option>
                        @foreach ($groups as $groupKey => $group)
                            <option value="{{ $groupKey }}" @selected($module === $groupKey)>{{ __($group['label_key'] ?? 'notifications.groups.'.$groupKey) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </x-card>

        <div class="space-y-2">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isUnread = $notification->read_at === null;
                @endphp
                <div class="flex items-start gap-3 rounded-xl border p-4 transition {{ $isUnread ? 'border-brand-100 bg-brand-50/40' : 'border-gray-200 bg-white' }}">
                    <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                        <x-notification-icon :module="$data['module'] ?? null" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ $data['url'] ?? route('dashboard') }}" class="truncate font-semibold text-gray-900 hover:text-brand-600">
                                {{ $data['title'] ?? __('header.notifications') }}
                            </a>
                            @if ($isUnread)
                                <x-badge status="brand">{{ __('notifications.page.unread') }}</x-badge>
                            @endif
                            @if (! empty($data['module']))
                                <span class="text-[11px] font-medium uppercase tracking-wide text-muted">
                                    {{ __(config('notifications.groups.'.$data['module'].'.label_key', 'notifications.groups.'.($data['module'] ?? 'general'))) }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink">{{ $data['body'] ?? $data['message'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <x-button variant="secondary" size="xs" type="submit">{{ __('notifications.page.mark_read') }}</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('notifications.unread', $notification->id) }}">
                                @csrf
                                <x-button variant="secondary" size="xs" type="submit">{{ __('notifications.page.mark_unread') }}</x-button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}" onsubmit="return confirm(@js(__('notifications.page.delete_confirm')));">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger-soft" size="xs" type="submit">{{ __('notifications.page.delete') }}</x-button>
                        </form>
                    </div>
                </div>
            @empty
                <x-card>
                    <x-empty-state icon="bell" :title="__('notifications.page.empty')" :description="__('notifications.page.empty_hint')" />
                </x-card>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
</x-app-layout>
