<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Leave') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('Leave Management')"
        :subtitle="__('Check your leave balance for :year and application status.', ['year' => $year])"
    >
        <x-slot name="actions">
            <x-button variant="primary" :href="route('leave.create')">
                {{ __('Apply for Leave') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-6">
        <!-- Baki Cuti -->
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
        </div>

        <!-- Senarai Permohonan Sendiri -->
        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Leave Type') }}</th>
                    <th class="px-4 py-3.5">{{ __('Date') }}</th>
                    <th class="px-4 py-3.5">{{ __('Days') }}</th>
                    <th class="px-4 py-3.5">{{ __('Reason & Remarks') }}</th>
                    <th class="px-4 py-3.5">{{ __('Attachment') }}</th>
                    <th class="px-4 py-3.5">{{ __('Status') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Actions') }}</th>
                </tr>
            </x-slot>

            @forelse ($requests as $leaveRequest)
                <tr class="hover:bg-gray-50/80 transition-colors">
                    <td class="px-4 py-3.5 font-medium text-gray-900">
                        {{ $leaveRequest->leaveType->name }}
                    </td>
                    <td class="px-4 py-3.5 text-ink whitespace-nowrap">
                        {{ $leaveRequest->start_date->format('d/m/Y') }} &ndash; {{ $leaveRequest->end_date->format('d/m/Y') }}
                    </td>
                    <td class="px-4 py-3.5 text-gray-900 font-medium">
                        {{ $leaveRequest->days }} {{ __('dashboard.days') }}
                    </td>
                    <td class="px-4 py-3.5 text-ink max-w-xs">
                        <p class="truncate" title="{{ $leaveRequest->reason }}">{{ $leaveRequest->reason }}</p>
                        @if ($leaveRequest->admin_remarks)
                            <p class="mt-1 text-xs text-muted">{{ __('Remarks:') }} {{ $leaveRequest->admin_remarks }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if ($leaveRequest->attachment_path)
                            <a
                                href="{{ route('leave.attachment', $leaveRequest) }}"
                                class="text-xs font-medium text-brand-600 hover:text-brand-700 underline"
                            >
                                {{ __('Download') }}
                            </a>
                        @else
                            <span class="text-xs text-muted">-</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge :status="$leaveRequest->status">
                            {{ $leaveRequest->statusLabel() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                        @if ($leaveRequest->isPending())
                            <form method="POST" action="{{ route('leave.destroy', $leaveRequest) }}" onsubmit="return confirm('{{ __('Cancel this leave request?') }}');">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger-soft" size="xs" type="submit">
                                    {{ __('Cancel') }}
                                </x-button>
                            </form>
                        @else
                            <span class="text-xs text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-4">
                        <x-empty-state compact icon="calendar" :title="__('No leave requests found.')">
                            <x-slot name="action">
                                <x-button variant="primary" size="sm" :href="route('leave.create')">{{ __('Apply for Leave') }}</x-button>
                            </x-slot>
                        </x-empty-state>
                    </td>
                </tr>
            @endforelse

            @if ($requests->hasPages())
                <x-slot name="footer">
                    {{ $requests->links() }}
                </x-slot>
            @endif
        </x-table>
    </div>
</x-app-layout>
