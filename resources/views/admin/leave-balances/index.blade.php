<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('User Leave Balances') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('Leave Entitlements')"
        :subtitle="__('Set leave day entitlements for year :year for each user.', ['year' => $year])"
    >
        <x-slot name="actions">
            <form method="GET" action="{{ route('admin.leave-balances.index') }}" class="flex items-center gap-2">
                <x-text-input type="number" name="year" :value="$year" min="2020" max="2100" class="w-28" />
                <x-button variant="secondary" type="submit" size="sm">{{ __('Change Year') }}</x-button>
            </form>
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('admin.leave-balances.update') }}">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}" />

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('User') }}</th>
                    @foreach ($leaveTypes as $type)
                        <th class="px-4 py-3.5 text-center">{{ $type->name }} ({{ $type->code }})</th>
                    @endforeach
                </tr>
            </x-slot>

            @foreach ($users as $user)
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                        <div class="text-xs text-ink">{{ $user->email }}</div>
                    </td>

                    @foreach ($leaveTypes as $type)
                        @php
                            $balance = $balanceMap[$user->id][$type->id] ?? null;
                        @endphp
                        <td class="px-4 py-3.5 text-center">
                            <div class="inline-flex flex-col items-center gap-1">
                                <input
                                    type="number"
                                    min="0"
                                    max="365"
                                    name="balances[{{ $user->id }}][{{ $type->id }}]"
                                    value="{{ old("balances.{$user->id}.{$type->id}", $balance?->entitled_days ?? 0) }}"
                                    class="w-24 rounded-lg border-gray-300 text-center text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                />
                                <span class="text-xs text-muted">{{ __('dashboard.used') }}: {{ $balance?->used_days ?? 0 }}</span>
                            </div>
                        </td>
                    @endforeach
                </tr>
            @endforeach

            <x-slot name="footer">
                <div class="flex justify-end">
                    <x-button variant="primary" type="submit">
                        {{ __('Save Entitlements') }}
                    </x-button>
                </div>
            </x-slot>
        </x-table>
    </form>
</x-app-layout>
