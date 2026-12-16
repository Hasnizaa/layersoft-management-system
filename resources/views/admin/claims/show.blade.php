<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Claim Review') }}</h1>
    </x-slot>

    <x-page-header
        :title="$claim->title"
        :subtitle="__('Applicant: :name | Date: :date', ['name' => $claim->user->name, 'date' => $claim->claim_date->format('d/m/Y')])"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('admin.claims.index')">
                {{ __('Back') }}
            </x-button>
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
                    <p class="text-xs font-medium uppercase text-muted">{{ __('Claim Amount') }}</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">RM {{ number_format((float) $claim->total_amount, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('Decision') }}</p>
                    <p class="mt-1 text-sm text-ink">
                        {{ $claim->decider ? $claim->decider->name . ' (' . $claim->decided_at?->format('d/m/Y H:i') . ')' : __('Not decided yet') }}
                    </p>
                </div>
            </div>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Item Description') }}</th>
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

        @if ($claim->isPending())
            <x-card>
                <h3 class="text-base font-semibold text-gray-900 mb-3">{{ __('Admin Decision') }}</h3>
                <form method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="admin_remarks" :value="__('Admin Remarks (Optional)')" />
                        <textarea
                            id="admin_remarks"
                            name="admin_remarks"
                            rows="3"
                            class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                        >{{ old('admin_remarks') }}</textarea>
                        <x-input-error :messages="$errors->get('admin_remarks')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <x-button
                            variant="danger-soft"
                            type="submit"
                            formaction="{{ route('admin.claims.reject', $claim) }}"
                        >
                            {{ __('Reject Claim') }}
                        </x-button>
                        <x-button
                            variant="primary"
                            type="submit"
                            formaction="{{ route('admin.claims.approve', $claim) }}"
                        >
                            {{ __('Approve Claim') }}
                        </x-button>
                    </div>
                </form>
            </x-card>
        @elseif ($claim->admin_remarks)
            <x-card>
                <p class="text-xs font-medium uppercase text-muted">{{ __('Admin Remarks') }}</p>
                <p class="mt-1 text-sm text-ink">{{ $claim->admin_remarks }}</p>
            </x-card>
        @endif
    </div>
</x-app-layout>
