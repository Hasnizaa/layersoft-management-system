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
                    <p class="mt-2 max-w-2xl text-sm text-white/85">{{ __('dashboard.admin_subtitle') }}</p>
                </div>

                <div class="flex shrink-0 flex-wrap gap-2">
                    <x-button variant="secondary" size="sm" :href="route('admin.leave-requests.index')">
                        {{ __('dashboard.review_leave') }}
                    </x-button>
                    <x-button variant="secondary" size="sm" :href="route('admin.claims.index')">
                        {{ __('dashboard.review_claims') }}
                    </x-button>
                </div>
            </div>
        </div>

        <!-- Kad Statistik -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card
                :label="__('dashboard.pending_approvals')"
                :value="$pendingLeaveCount + $pendingClaimCount"
                icon="clipboard-check"
                tone="brand"
                :hint="__('dashboard.needs_review')"
            >
                <x-slot name="footer">
                    <div class="flex items-center justify-between gap-3">
                        <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}" class="font-medium text-brand-600 hover:text-brand-700">
                            {{ __('dashboard.pending_leave') }} ({{ $pendingLeaveCount }})
                        </a>
                        <a href="{{ route('admin.claims.index', ['status' => 'pending']) }}" class="font-medium text-brand-600 hover:text-brand-700">
                            {{ __('dashboard.pending_claims') }} ({{ $pendingClaimCount }})
                        </a>
                    </div>
                </x-slot>
            </x-stat-card>
            <x-stat-card
                :label="__('dashboard.open_tickets')"
                :value="$openTicketsCount"
                icon="chat-bubble"
                tone="info"
                :href="route('modules.helpdesk')"
                :hint="__('dashboard.unassigned_tickets').': '.$unassignedTicketsCount"
            />
            <x-stat-card
                :label="__('dashboard.active_projects')"
                :value="$activeProjectsCount"
                icon="view-columns"
                tone="success"
                :href="route('modules.project')"
                :hint="__('dashboard.overdue_project_cards').': '.$overdueProjectCardsCount"
            />
            <x-stat-card
                :label="__('dashboard.documents_this_month')"
                :value="$documentsThisMonthCount"
                icon="folder"
                tone="neutral"
                :href="route('modules.documents')"
                :hint="now()->translatedFormat('F Y')"
            />
        </div>

        <!-- Carta Ringkas -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <!-- Kesihatan Projek -->
            <x-card>
                <x-slot name="header">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-gray-900">{{ __('dashboard.project_health_summary') }}</h3>
                        <a href="{{ route('modules.project') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">{{ __('dashboard.view_all') }} &rarr;</a>
                    </div>
                </x-slot>

                @php
                    $healthTotal = max(1, $activeProjectsCount);
                    $healthConfig = config('projects.health', []);
                @endphp

                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-3xl font-bold tracking-tight text-gray-900">{{ $activeProjectsCount }}</p>
                        <p class="text-xs text-muted">{{ __('dashboard.active_projects') }}</p>
                    </div>
                    <p class="text-xs text-ink">{{ __('dashboard.overdue_project_cards') }}: <span class="font-semibold {{ $overdueProjectCardsCount > 0 ? 'text-danger' : 'text-gray-900' }}">{{ $overdueProjectCardsCount }}</span></p>
                </div>

                @if ($activeProjectsCount > 0)
                    <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-gray-100" role="img" aria-label="{{ __('dashboard.project_health_summary') }}">
                        @foreach ($projectHealthSummary as $key => $count)
                            @continue($count === 0)
                            <span class="h-full" style="width: {{ round($count / $healthTotal * 100) }}%; background-color: {{ $healthConfig[$key]['hex'] ?? '#6b7280' }};"></span>
                        @endforeach
                    </div>

                    <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-xs sm:grid-cols-3">
                        @foreach ($projectHealthSummary as $key => $count)
                            @continue($count === 0)
                            <li class="flex items-center gap-2 text-ink">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $healthConfig[$key]['hex'] ?? '#6b7280' }};"></span>
                                <span class="truncate">{{ __($healthConfig[$key]['label_key'] ?? 'projects.health.'.$key) }}</span>
                                <span class="ms-auto font-semibold text-gray-900">{{ $count }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state compact icon="folder" :title="__('dashboard.no_projects')" />
                @endif
            </x-card>

            <!-- Ringkasan Tiket -->
            <x-card>
                <x-slot name="header">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-gray-900">{{ __('dashboard.ticket_snapshot') }}</h3>
                        <a href="{{ route('modules.helpdesk') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">{{ __('dashboard.view_all') }} &rarr;</a>
                    </div>
                </x-slot>

                @php $ticketTotal = max(1, $openTicketsCount); @endphp
                <div class="space-y-4">
                    @foreach ([
                        ['label' => __('dashboard.open_tickets'), 'value' => $openTicketsCount, 'bar' => 'bg-info'],
                        ['label' => __('dashboard.unassigned_tickets'), 'value' => $unassignedTicketsCount, 'bar' => 'bg-warning'],
                        ['label' => __('dashboard.overdue_tickets'), 'value' => $overdueTicketsCount, 'bar' => 'bg-danger'],
                        ['label' => __('dashboard.resolved_this_week'), 'value' => $resolvedThisWeekCount, 'bar' => 'bg-success'],
                    ] as $row)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                                <span class="font-medium text-ink">{{ $row['label'] }}</span>
                                <span class="font-bold text-gray-900">{{ $row['value'] }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full {{ $row['bar'] }}" style="width: {{ min(100, round($row['value'] / $ticketTotal * 100)) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <!-- Staf Bercuti Hari Ini & Aktiviti Terkini -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <!-- Staf Bercuti Hari Ini -->
            <x-card :padding="false">
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.staff_on_leave_today') }}</h3>
                        <x-badge status="brand">{{ $staffOnLeaveToday->count() }}</x-badge>
                    </div>
                </x-slot>
                <div class="divide-y divide-gray-100">
                    @forelse ($staffOnLeaveToday as $leave)
                        <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :name="$leave->user->name" size="sm" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900">{{ $leave->user->name }}</p>
                                    <p class="text-xs text-ink">
                                        {{ $leave->leaveType->name }} &middot; {{ $leave->start_date->format('d/m/Y') }} &ndash; {{ $leave->end_date->format('d/m/Y') }}
                                    </p>
                                </div>
                            </div>
                            <x-badge status="approved">{{ __('status.approved') }}</x-badge>
                        </div>
                    @empty
                        <x-empty-state compact icon="check" :title="__('dashboard.no_staff_on_leave')" />
                    @endforelse
                </div>
            </x-card>

            <!-- Aktiviti Terkini -->
            <x-card :padding="false">
                <x-slot name="header">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.recent_activities') }}</h3>
                </x-slot>
                <div class="divide-y divide-gray-100">
                    @forelse ($recentActivities as $activity)
                        <a href="{{ $activity['url'] }}" class="flex items-center justify-between gap-4 px-6 py-3.5 transition-ui hover:bg-gray-50/80">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-muted">
                                    <x-nav-icon :name="$activity['type'] === 'leave' ? 'calendar-days' : 'receipt'" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900">
                                        {{ $activity['user_name'] }}
                                        <span class="font-normal text-ink">&mdash; {{ $activity['summary'] }}</span>
                                    </p>
                                    <p class="text-xs text-muted">
                                        {{ $activity['type'] === 'leave' ? __('dashboard.type_leave') : __('dashboard.type_claim') }}
                                        &middot; {{ $activity['created_at']->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                            <x-badge :status="$activity['status']">
                                {{ __('status.'.$activity['status']) }}
                            </x-badge>
                        </a>
                    @empty
                        <x-empty-state compact icon="bell" :title="__('dashboard.no_recent_activities')" />
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
