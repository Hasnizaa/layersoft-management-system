<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('claims.approvals_title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('claims.approvals_title')"
        :subtitle="__('claims.approvals_subtitle')"
    />

    <div class="space-y-4">
        <x-card :padding="false" class="p-4">
            <form method="GET" action="{{ route('admin.claims.index') }}" class="flex flex-wrap items-center gap-3">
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
                    <x-button variant="secondary" :href="route('admin.claims.index')" size="sm">{{ __('Reset') }}</x-button>
                @endif
            </form>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Applicant') }}</th>
                    <th class="px-4 py-3.5">{{ __('Claim Title') }}</th>
                    <th class="px-4 py-3.5">{{ __('Date') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Amount (RM)') }}</th>
                    <th class="px-4 py-3.5">{{ __('Status') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Actions') }}</th>
                </tr>
            </x-slot>

            @forelse ($claims as $claim)
                <tr class="hover:bg-gray-50/80 transition-colors">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $claim->user->name }}</div>
                        <div class="text-xs text-ink">{{ $claim->user->department ?? $claim->user->email }}</div>
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="font-medium text-gray-900">{{ $claim->title }}</div>
                        <div class="text-xs text-muted">{{ $claim->items_count }} item</div>
                    </td>
                    <td class="px-4 py-3.5 text-ink whitespace-nowrap">{{ $claim->claim_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3.5 text-right font-semibold text-gray-900">RM {{ number_format((float) $claim->total_amount, 2) }}</td>
                    <td class="px-4 py-3.5">
                        <x-badge :status="$claim->status">{{ $claim->statusLabel() }}</x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <x-button variant="secondary" size="xs" :href="route('admin.claims.show', $claim)">
                            {{ __('Review') }}
                        </x-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-4">
                        <x-empty-state compact icon="folder" :title="__('No claims found.')" />
                    </td>
                </tr>
            @endforelse

            @if ($claims->hasPages())
                <x-slot name="footer">
                    {{ $claims->links() }}
                </x-slot>
            @endif
        </x-table>
    </div>
</x-app-layout>
