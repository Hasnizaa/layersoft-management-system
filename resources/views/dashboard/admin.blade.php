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
                {{ __('dashboard.admin_subtitle') }}
            </p>
        </x-card>

        <!-- Kad Menunggu Kelulusan + Placeholder -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <!-- Menunggu Kelulusan -->
            <x-card class="border-brand-200/80">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-gray-900">{{ __('dashboard.pending_approvals') }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-brand-600">
                            {{ $pendingLeaveCount + $pendingClaimCount }}
                        </p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 space-y-1.5 border-t border-gray-100 pt-3 text-xs">
                    <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}" class="flex items-center justify-between text-ink hover:text-brand-600 transition">
                        <span>{{ __('dashboard.pending_leave') }}</span>
                        <span class="font-bold text-gray-900">{{ $pendingLeaveCount }} &rarr;</span>
                    </a>
                    <a href="{{ route('admin.claims.index', ['status' => 'pending']) }}" class="flex items-center justify-between text-ink hover:text-brand-600 transition">
                        <span>{{ __('dashboard.pending_claims') }}</span>
                        <span class="font-bold text-gray-900">{{ $pendingClaimCount }} &rarr;</span>
                    </a>
                </div>
            </x-card>

            <!-- Tiket Terbuka -->
            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-ink">{{ __('dashboard.open_tickets') }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $openTicketsCount }}</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-muted">{{ __('dashboard.coming_soon') }}</p>
            </x-card>

            <!-- Projek Aktif -->
            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-ink">{{ __('dashboard.active_projects') }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $activeProjectsCount }}</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 border-t border-gray-100 pt-3">
                    <p class="text-xs text-ink">
                        {{ __('dashboard.overdue_project_cards') }}: <span class="font-semibold {{ $overdueProjectCardsCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $overdueProjectCardsCount }}</span>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($projectHealthSummary as $key => $count)
                            @continue($count === 0)
                            <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-semibold text-white" style="background-color: {{ config('projects.health.'.$key.'.hex', '#6b7280') }};">
                                {{ __(config('projects.health.'.$key.'.label_key', 'projects.health.'.$key)) }}: {{ $count }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </x-card>

            <!-- Dokumen Bulan Ini -->
            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-ink">{{ __('dashboard.documents_this_month') }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ $documentsThisMonthCount }}</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gray-100 text-gray-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                        </svg>
                    </div>
                </div>
                <p class="mt-4 text-xs text-muted">{{ __('dashboard.coming_soon') }}</p>
            </x-card>
        </div>

        <!-- Staf Bercuti Hari Ini & Aktiviti Terkini -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Staf Bercuti Hari Ini -->
            <x-card :padding="false">
                <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.staff_on_leave_today') }}</h3>
                    <x-badge status="brand">{{ $staffOnLeaveToday->count() }}</x-badge>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($staffOnLeaveToday as $leave)
                        <div class="px-6 py-3.5 flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ $leave->user->name }}</p>
                                <p class="text-xs text-ink">
                                    {{ $leave->leaveType->name }} &middot; {{ $leave->start_date->format('d/m/Y') }} &ndash; {{ $leave->end_date->format('d/m/Y') }}
                                </p>
                            </div>
                            <x-badge status="approved">{{ __('status.approved') }}</x-badge>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-center text-sm text-ink">
                            {{ __('dashboard.no_staff_on_leave') }}
                        </div>
                    @endforelse
                </div>
            </x-card>

            <!-- 5 Aktiviti Terkini -->
            <x-card :padding="false">
                <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('dashboard.recent_activities') }}</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($recentActivities as $activity)
                        <a href="{{ $activity['url'] }}" class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-gray-50/80 transition">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate">
                                    {{ $activity['user_name'] }}
                                    <span class="font-normal text-ink">&mdash; {{ $activity['summary'] }}</span>
                                </p>
                                <p class="text-xs text-muted">
                                    {{ $activity['type'] === 'leave' ? __('dashboard.type_leave') : __('dashboard.type_claim') }}
                                    &middot; {{ $activity['created_at']->diffForHumans() }}
                                </p>
                            </div>
                            <x-badge :status="$activity['status']">
                                {{ __('status.'.$activity['status']) }}
                            </x-badge>
                        </a>
                    @empty
                        <div class="px-6 py-8 text-center text-sm text-ink">
                            {{ __('dashboard.no_recent_activities') }}
                        </div>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
