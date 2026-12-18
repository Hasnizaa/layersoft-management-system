<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('nav.dashboard') }}</h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Kad Sambutan -->
        <div class="relative overflow-hidden rounded-card bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -right-16 -top-20 h-64 w-64 rounded-full border border-white/15 bg-white/5"></div>
                <div class="absolute -bottom-24 right-24 h-52 w-52 rounded-full border border-white/10"></div>
            </div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/70">{{ now()->translatedFormat('l, d F Y') }}</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ __('dashboard.welcome', ['name' => Auth::user()->name]) }}</h2>
                    <p class="mt-2 max-w-2xl text-sm text-white/85">{{ __('dashboard.user_subtitle') }}</p>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2">
                    @if (Auth::user()->canAccess('leave'))
                        <x-button variant="secondary" size="sm" :href="route('leave.create')">
                            {{ __('Apply for Leave') }}
                        </x-button>
                    @endif
                    @if (Auth::user()->canAccess('claim'))
                        <x-button variant="secondary" size="sm" :href="route('claims.create')">
                            {{ __('New Claim') }}
                        </x-button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Baki Cuti + Tugasan Projek -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($balances as $balance)
                @php
                    $entitled = max(1, (int) $balance->entitled_days);
                    $percent = min(100, max(0, (int) round($balance->remainingDays() / $entitled * 100)));
                    $circumference = 2 * M_PI * 20;
                @endphp
                <x-card class="transition-ui hover:shadow-card">
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-gray-900">{{ $balance->leaveType->name }}</p>
                            <p class="text-xs text-muted">{{ $balance->leaveType->code }} &middot; {{ $year }}</p>
                            <p class="mt-2 text-2xl font-bold tracking-tight text-gray-900">
                                {{ $balance->remainingDays() }}
                                <span class="text-xs font-normal text-muted">{{ __('dashboard.days_remaining') }}</span>
                            </p>
                        </div>

                        <div class="relative h-16 w-16 shrink-0">
                            <svg viewBox="0 0 48 48" class="h-16 w-16 -rotate-90" aria-hidden="true">
                                <circle cx="24" cy="24" r="20" fill="none" stroke="currentColor" stroke-width="4" class="text-gray-100" />
                                <circle
                                    cx="24" cy="24" r="20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"
                                    class="text-brand-500 transition-all duration-500"
                                    stroke-dasharray="{{ $circumference }}"
                                    stroke-dashoffset="{{ $circumference - ($circumference * $percent / 100) }}"
                                />
                            </svg>
                            <span class="absolute inset-0 flex items-center justify-center text-[11px] font-bold text-brand-700">{{ $percent }}%</span>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-xs text-ink">
                        <span>{{ __('dashboard.entitled') }}: <strong class="text-gray-900">{{ $balance->entitled_days }}</strong></span>
                        <span>{{ __('dashboard.used') }}: <strong class="text-gray-900">{{ $balance->used_days }}</strong></span>
                    </div>
                </x-card>
            @endforeach

            <x-stat-card
                :label="__('dashboard.my_project_tasks')"
                :value="$projectTasksCount"
                icon="view-columns"
                tone="success"
                :hint="__('dashboard.overdue').': '.$overdueProjectTasksCount"
                :href="Auth::user()->canAccess('project') ? route('modules.project') : null"
            >
                @if (Auth::user()->canAccess('project'))
                    <x-slot name="footer">
                        <a href="{{ route('modules.project') }}" class="font-medium text-brand-600 hover:text-brand-700">{{ __('dashboard.view_all') }} &rarr;</a>
                    </x-slot>
                @endif
            </x-stat-card>
        </div>

        <!-- Tugasan Akan Datang & Milestone -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card :padding="false">
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.my_project_tasks') }}</h3>
                        @if (Auth::user()->canAccess('project'))
                            <a href="{{ route('modules.project') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">{{ __('dashboard.view_all') }} &rarr;</a>
                        @endif
                    </div>
                </x-slot>

                <div class="divide-y divide-gray-100">
                    @forelse ($upcomingProjectTasks as $task)
                        <a href="{{ $task['url'] }}" class="flex items-center justify-between gap-4 px-6 py-3.5 transition-ui hover:bg-gray-50/80">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $task['title'] }}</p>
                                <p class="text-xs text-muted">{{ $task['board_name'] }}</p>
                            </div>
                            <span @class(['shrink-0 text-xs font-semibold', 'text-danger' => $task['is_overdue'], 'text-muted' => ! $task['is_overdue']])>
                                {{ $task['due_at'] ? $task['due_at']->format('d/m') : '&mdash;' }}
                            </span>
                        </a>
                    @empty
                        <x-empty-state compact icon="check" :title="__('dashboard.no_upcoming_tasks')" />
                    @endforelse
                </div>
            </x-card>

            <x-card>
                <x-slot name="header">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.upcoming_milestones') }}</h3>
                </x-slot>

                <div class="space-y-3">
                    @forelse ($upcomingMilestones as $milestone)
                        <a href="{{ $milestone['url'] }}" class="flex items-center justify-between gap-3 text-xs transition-ui hover:text-brand-600">
                            <span class="truncate text-gray-800">{{ $milestone['title'] }} <span class="text-muted">({{ $milestone['board_name'] }})</span></span>
                            <span class="shrink-0 font-medium text-purple-700">{{ $milestone['due_date']->format('d/m') }}</span>
                        </a>
                    @empty
                        <p class="text-xs text-muted">{{ __('dashboard.no_upcoming_milestones') }}</p>
                    @endforelse
                </div>

                <h3 class="mt-5 border-t border-gray-100 pt-4 text-sm font-semibold text-gray-900">{{ __('dashboard.my_due_soon_cards') }}</h3>
                <div class="mt-3 space-y-3">
                    @forelse ($myDueSoonCards as $card)
                        <a href="{{ $card['url'] }}" class="flex items-center justify-between gap-3 text-xs transition-ui hover:text-brand-600">
                            <span class="truncate text-gray-800">{{ $card['title'] }} <span class="text-muted">({{ $card['board_name'] }})</span></span>
                            <span class="shrink-0 font-medium text-amber-700">{{ $card['due_at']?->format('d/m H:i') }}</span>
                        </a>
                    @empty
                        <p class="text-xs text-muted">{{ __('dashboard.no_due_soon_cards') }}</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <!-- Permohonan Terkini & Memo Terbaru -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-card :padding="false">
                <x-slot name="header">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.my_recent_requests') }}</h3>
                </x-slot>
                <div class="divide-y divide-gray-100">
                    @forelse ($recentRequests as $item)
                        <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-4 px-6 py-3.5 transition-ui hover:bg-gray-50/80">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-muted">
                                    <x-nav-icon :name="$item['type'] === 'leave' ? 'calendar-days' : 'receipt'" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900">{{ $item['title'] }}</p>
                                    <p class="text-xs text-ink">
                                        {{ $item['type'] === 'leave' ? __('dashboard.type_leave') : __('dashboard.type_claim') }}
                                        &middot; {{ $item['subtitle'] }}
                                    </p>
                                </div>
                            </div>
                            <x-badge :status="$item['status']">
                                {{ __('status.'.$item['status']) }}
                            </x-badge>
                        </a>
                    @empty
                        <x-empty-state compact icon="inbox" :title="__('dashboard.no_recent_requests')" />
                    @endforelse
                </div>
            </x-card>

            <x-card :padding="false">
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.latest_memos') }}</h3>
                        @if ($canAccessMemo)
                            <a href="{{ route('modules.memo') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">{{ __('dashboard.view_all') }} &rarr;</a>
                        @endif
                    </div>
                </x-slot>
                <div class="divide-y divide-gray-100">
                    @if (! $canAccessMemo)
                        <x-empty-state compact icon="folder" :title="__('dashboard.no_memo_access')" />
                    @else
                        @forelse ($latestMemos as $memo)
                            <a href="{{ route('memos.show', $memo) }}" class="flex items-center justify-between gap-4 px-6 py-3.5 transition-ui hover:bg-gray-50/80">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900">{{ $memo->title }}</p>
                                    <p class="text-xs text-ink">{{ $memo->ref_no }} &middot; {{ $memo->memo_date->format('d/m/Y') }}</p>
                                </div>
                                <x-badge status="brand">{{ $memo->category }}</x-badge>
                            </a>
                        @empty
                            <x-empty-state compact icon="folder" :title="__('dashboard.no_memos')" />
                        @endforelse
                    @endif
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
