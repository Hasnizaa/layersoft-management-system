<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('leave.approvals_title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('leave.approvals_title')"
        :subtitle="__('leave.approvals_subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('admin.leave-balances.index')">
                {{ __('Manage Leave Balances') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-4">
        <x-card :padding="false" class="p-4">
            <form method="GET" action="{{ route('admin.leave-requests.index') }}" class="flex flex-wrap items-center gap-3">
                <label for="status" class="text-sm font-medium text-gray-700">{{ __('Filter Status:') }}</label>
                <select
                    id="status"
                    name="status"
                    class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                >
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="pending" @selected($status === 'pending')>{{ __('status.pending') }}</option>
                    <option value="approved" @selected($status === 'approved')>{{ __('status.approved') }}</option>
                    <option value="rejected" @selected($status === 'rejected')>{{ __('status.rejected') }}</option>
                </select>
                <x-button variant="primary" type="submit" size="sm">{{ __('Filter') }}</x-button>
                @if ($status !== '')
                    <x-button variant="secondary" :href="route('admin.leave-requests.index')" size="sm">{{ __('Reset') }}</x-button>
                @endif
            </form>
        </x-card>

        @if ($errors->any())
            <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Applicant') }}</th>
                    <th class="px-4 py-3.5">{{ __('Type & Duration') }}</th>
                    <th class="px-4 py-3.5">{{ __('Reason & Attachment') }}</th>
                    <th class="px-4 py-3.5">{{ __('Status') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Admin Decision') }}</th>
                </tr>
            </x-slot>

            @forelse ($requests as $leaveRequest)
                <tr class="hover:bg-gray-50/80 transition-colors align-top">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $leaveRequest->user->name }}</div>
                        <div class="text-xs text-ink">{{ $leaveRequest->user->department ?? $leaveRequest->user->email }}</div>
                    </td>
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="font-medium text-gray-900">{{ $leaveRequest->leaveType->name }} ({{ $leaveRequest->days }} {{ __('dashboard.days') }})</div>
                        <div class="text-xs text-ink">{{ $leaveRequest->start_date->format('d/m/Y') }} &ndash; {{ $leaveRequest->end_date->format('d/m/Y') }}</div>
                    </td>
                    <td class="px-4 py-3.5 text-ink max-w-xs">
                        <p>{{ $leaveRequest->reason }}</p>
                        @if ($leaveRequest->attachment_path)
                            <a
                                href="{{ route('leave.attachment', $leaveRequest) }}"
                                class="mt-1 inline-block text-xs font-medium text-brand-600 hover:text-brand-700 underline"
                            >
                                {{ __('Download Attachment') }}
                            </a>
                        @endif
                        @if ($leaveRequest->admin_remarks)
                            <p class="mt-1 text-xs text-muted">{{ __('Remarks:') }} {{ $leaveRequest->admin_remarks }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge :status="$leaveRequest->status">
                            {{ $leaveRequest->statusLabel() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        @if ($leaveRequest->isPending())
                            <form method="POST" class="inline-flex flex-col items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <input
                                    type="text"
                                    name="admin_remarks"
                                    placeholder="{{ __('Remarks (optional)') }}"
                                    class="w-48 rounded-lg border-gray-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                />
                                <div class="flex items-center gap-2">
                                    <x-button
                                        variant="success-soft"
                                        size="xs"
                                        type="submit"
                                        formaction="{{ route('admin.leave-requests.approve', $leaveRequest) }}"
                                    >
                                        {{ __('Approve') }}
                                    </x-button>
                                    <x-button
                                        variant="danger-soft"
                                        size="xs"
                                        type="submit"
                                        formaction="{{ route('admin.leave-requests.reject', $leaveRequest) }}"
                                    >
                                        {{ __('Reject') }}
                                    </x-button>
                                </div>
                            </form>
                        @else
                            <div class="text-xs text-muted">
                                {{ __('By :name', ['name' => $leaveRequest->decider?->name ?? '-']) }}<br />
                                {{ $leaveRequest->decided_at?->format('d/m/Y H:i') }}
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-4">
                        <x-empty-state compact icon="calendar" :title="__('No leave requests found.')" />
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
