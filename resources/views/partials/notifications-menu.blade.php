<div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-4 py-3">
    <span class="text-sm font-semibold text-gray-900">
        {{ __('header.notifications') }}
        @if ($unreadCount > 0)
            <span class="ms-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
        @endif
    </span>
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                {{ __('header.mark_all_read') }}
            </button>
        </form>
    @endif
</div>

<div class="max-h-96 divide-y divide-gray-100 overflow-y-auto">
    @forelse ($notifications as $notification)
        @php
            $data = $notification->data;
            $isUnread = $notification->read_at === null;
        @endphp
        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
            @csrf
            <button type="submit" class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-gray-50">
                <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-notification-icon :module="$data['module'] ?? null" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-start gap-2">
                        <span class="line-clamp-1 text-xs font-semibold text-gray-900">
                            {{ $data['title'] ?? __('header.notifications') }}
                        </span>
                        @if ($isUnread)
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-500" aria-label="{{ __('notifications.bell.item_unread') }}"></span>
                        @endif
                    </span>
                    <span class="mt-0.5 line-clamp-2 block text-xs text-ink">
                        {{ $data['body'] ?? $data['message'] ?? '' }}
                    </span>
                    <span class="mt-1 block text-[11px] text-muted">
                        {{ $notification->created_at?->diffForHumans() }}
                    </span>
                </span>
            </button>
        </form>
    @empty
        <div class="px-4 py-8 text-center text-xs text-ink">
            {{ __('notifications.bell.empty') }}
        </div>
    @endforelse
</div>

<div class="border-t border-gray-100 bg-gray-50/70 px-4 py-2.5 text-center">
    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
        {{ __('notifications.bell.view_all') }}
    </a>
</div>
