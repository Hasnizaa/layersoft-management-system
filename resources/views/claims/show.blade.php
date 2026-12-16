<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Claim Details') }}</h1>
    </x-slot>

    <x-page-header
        :title="$claim->title"
        :subtitle="__('Claim Date: :date', ['date' => $claim->claim_date->format('d/m/Y')])"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('modules.claim')">
                {{ __('Back') }}
            </x-button>
            @if ($claim->isPending())
                <x-button variant="primary" :href="route('claims.edit', $claim)">
                    {{ __('Edit') }}
                </x-button>
            @endif
        </x-slot>
    </x-page-header>

    <div class="space-y-6">
        <x-card>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('Status') }}</p>
                    <div class="mt-1">
                        <x-badge :status="$claim->status">{{ $claim->statusLabel() }}</x-badge>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('Total Amount') }}</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">RM {{ number_format((float) $claim->total_amount, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('Admin Remarks') }}</p>
                    <p class="mt-1 text-sm text-ink">{{ $claim->admin_remarks ?: '-' }}</p>
                </div>
            </div>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Description') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Amount (RM)') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Receipt') }}</th>
                </tr>
            </x-slot>

            @foreach ($claim->items as $item)
                <tr>
                    <td class="px-4 py-3.5 font-medium text-gray-900">{{ $item->description }}</td>
                    <td class="px-4 py-3.5 text-right text-gray-900">RM {{ number_format((float) $item->amount, 2) }}</td>
                    <td class="px-4 py-3.5 text-right">
                        @if ($item->receipt_path)
                            <a
                                href="{{ route('claims.items.receipt', [$claim, $item]) }}"
                                class="text-xs font-medium text-brand-600 hover:text-brand-700 underline"
                            >
                                {{ __('Download Receipt') }}
                            </a>
                        @else
                            <span class="text-xs text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </div>
</x-app-layout>
