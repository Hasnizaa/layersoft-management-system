<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('nav.dashboard') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Kad Sambutan -->
        <x-card>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">
                {{ __('dashboard.welcome', ['name' => Auth::user()->name]) }}
            </h2>
            <p class="mt-1.5 text-sm text-ink">
                {{ __('dashboard.user_subtitle') }}
            </p>
        </x-card>

        <!-- Kad Baki Cuti (AL & MC) + Tugasan Projek Saya -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($balances as $balance)
                <x-card>
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-ink">
                                {{ $balance->leaveType->name }} ({{ $balance->leaveType->code }})
                            </p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">
                                {{ $balance->remainingDays() }}
                                <span class="text-sm font-normal text-muted">{{ __('dashboard.days_remaining') }}</span>
                            </p>
                        </div>
                        <x-badge status="brand">{{ $year }}</x-badge>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-xs text-ink">
                        <span>{{ __('dashboard.entitled') }}: <strong class="text-gray-900">{{ $balance->entitled_days }}</strong> {{ __('dashboard.days') }}</span>
                        <span>{{ __('dashboard.used') }}: <strong class="text-gray-900">{{ $balance->used_days }}</strong> {{ __('dashboard.days') }}</span>
                    </div>
                </x-card>
            @endforeach

            <!-- Tugasan Projek Saya -->
            <x-card>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-ink">{{ __('dashboard.my_project_tasks') }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $projectTasksCount }}</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 border-t border-gray-100 pt-3 text-xs text-ink flex items-center justify-between">
                    <span>{{ __('dashboard.overdue') }}: <span class="font-semibold {{ ($overdueProjectTasksCount ?? 0) > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $overdueProjectTasksCount ?? 0 }}</span></span>
                    @if (Auth::user()->canAccess('project'))
                        <a href="{{ route('modules.project') }}" class="text-brand-600 hover:text-brand-700 font-medium">{{ __('dashboard.view_all') }}</a>
                    @endif
                </div>
                @if(!empty($upcomingProjectTasks) && $upcomingProjectTasks->count())
                    <ul class="mt-3 space-y-1.5">
                        @foreach($upcomingProjectTasks as $task)
                            <li>
                                <a href="{{ $task['url'] }}" class="flex items-center justify-between gap-2 text-xs hover:text-brand-600">
                                    <span class="truncate text-gray-800">{{ $task['title'] }}</span>
                                    <span class="{{ $task['is_overdue'] ? 'text-red-600 font-medium' : 'text-muted' }}">{{ $task['due_at'] ? $task['due_at']->format('d/m') : '?' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <!-- Milestone & Kad Projek Akan Datang -->
            <x-card>
                <h3 class="text-sm font-semibold text-gray-900">{{ __('dashboard.upcoming_milestones') }}</h3>
                @forelse($upcomingMilestones as $milestone)
                    <a href="{{ $milestone['url'] }}" class="mt-3 flex items-center justify-between gap-3 text-xs hover:text-brand-600">
                        <span class="truncate text-gray-800">{{ $milestone['title'] }} <span class="text-muted">({{ $milestone['board_name'] }})</span></span>
                        <span class="shrink-0 font-medium text-purple-700">{{ $milestone['due_date']->format('d/m') }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-xs text-muted">{{ __('dashboard.no_upcoming_milestones') }}</p>
                @endforelse

                <h3 class="mt-5 border-t border-gray-100 pt-4 text-sm font-semibold text-gray-900">{{ __('dashboard.my_due_soon_cards') }}</h3>
                @forelse($myDueSoonCards as $card)
                    <a href="{{ $card['url'] }}" class="mt-3 flex items-center justify-between gap-3 text-xs hover:text-brand-600">
                        <span class="truncate text-gray-800">{{ $card['title'] }} <span class="text-muted">({{ $card['board_name'] }})</span></span>
                        <span class="shrink-0 font-medium text-amber-700">{{ $card['due_at']?->format('d/m H:i') }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-xs text-muted">{{ __('dashboard.no_due_soon_cards') }}</p>
                @endforelse
            </x-card>
        </div>

        <!-- 5 Permohonan Terkini & 3 Memo Terbaru -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- 5 Permohonan Terkini -->
            <x-card :padding="false">
                <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.my_recent_requests') }}</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($recentRequests as $item)
                        <a href="{{ $item['url'] }}" class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/80 transition">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $item['title'] }}</p>
                                <p class="text-xs text-ink">
                                    {{ $item['type'] === 'leave' ? __('dashboard.type_leave') : __('dashboard.type_claim') }}
                                    &middot; {{ $item['subtitle'] }}
                                </p>
                            </div>
                            <x-badge :status="$item['status']">
                                {{ __('status.'.$item['status']) }}
                            </x-badge>
                        </a>
                    @empty
                        <div class="px-6 py-8 text-center text-sm text-ink">
                            {{ __('dashboard.no_recent_requests') }}
                        </div>
                    @endforelse
                </div>
            </x-card>

            <!-- 3 Memo Terbaru -->
            <x-card :padding="false">
                <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.latest_memos') }}</h3>
                    @if ($canAccessMemo)
                        <a href="{{ route('modules.memo') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                            {{ __('dashboard.view_all') }} &rarr;
                        </a>
                    @endif
                </div>
                <div class="divide-y divide-gray-100">
                    @if (! $canAccessMemo)
                        <div class="px-6 py-8 text-center text-sm text-ink">
                            {{ __('dashboard.no_memo_access') }}
                        </div>
                    @else
                        @forelse ($latestMemos as $memo)
                            <a href="{{ route('memos.show', $memo) }}" class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/80 transition">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $memo->title }}</p>
                                    <p class="text-xs text-ink">
                                        {{ $memo->ref_no }} &middot; {{ $memo->memo_date->format('d/m/Y') }}
                                    </p>
                                </div>
                                <x-badge status="brand">{{ $memo->category }}</x-badge>
                            </a>
                        @empty
                            <div class="px-6 py-8 text-center text-sm text-ink">
                                {{ __('dashboard.no_memos') }}
                            </div>
                        @endforelse
                    @endif
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
