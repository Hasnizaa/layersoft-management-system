<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Claims') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('My Claims')"
        :subtitle="__('Manage your expense claims and check approval status.')"
    >
        <x-slot name="actions">
            <x-button variant="primary" :href="route('claims.create')">
                {{ __('Create Claim') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-table>
        <x-slot name="head">
            <tr>
                <th class="px-4 py-3.5">{{ __('Title') }}</th>
                <th class="px-4 py-3.5">{{ __('Date') }}</th>
                <th class="px-4 py-3.5">{{ __('Items') }}</th>
                <th class="px-4 py-3.5 text-right">{{ __('Amount (RM)') }}</th>
                <th class="px-4 py-3.5">{{ __('Status') }}</th>
                <th class="px-4 py-3.5 text-right">{{ __('Actions') }}</th>
            </tr>
        </x-slot>

        @forelse ($claims as $claim)
            <tr class="hover:bg-gray-50/80 transition-colors">
                <td class="px-4 py-3.5">
                    <a href="{{ route('claims.show', $claim) }}" class="font-semibold text-gray-900 hover:text-brand-600">
                        {{ $claim->title }}
                    </a>
                </td>
                <td class="px-4 py-3.5 text-ink whitespace-nowrap">
                    {{ $claim->claim_date->format('d/m/Y') }}
                </td>
                <td class="px-4 py-3.5 text-ink">
                    {{ $claim->items_count }} item
                </td>
                <td class="px-4 py-3.5 text-right font-semibold text-gray-900 whitespace-nowrap">
                    RM {{ number_format((float) $claim->total_amount, 2) }}
                </td>
                <td class="px-4 py-3.5">
                    <x-badge :status="$claim->status">{{ $claim->statusLabel() }}</x-badge>
                </td>
                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-2">
                        <x-button variant="secondary" size="xs" :href="route('claims.show', $claim)">
                            {{ __('View') }}
                        </x-button>
                        @if ($claim->isPending())
                            <x-button variant="secondary" size="xs" :href="route('claims.edit', $claim)">
                                {{ __('Edit') }}
                            </x-button>
                            <form method="POST" action="{{ route('claims.destroy', $claim) }}" onsubmit="return confirm('{{ __('Cancel this claim?') }}');">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger-soft" size="xs" type="submit">
                                    {{ __('Cancel') }}
                                </x-button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-4">
                    <x-empty-state compact icon="folder" :title="__('No claims found.')">
                        <x-slot name="action">
                            <x-button variant="primary" size="sm" :href="route('claims.create')">{{ __('Create Claim') }}</x-button>
                        </x-slot>
                    </x-empty-state>
                </td>
            </tr>
        @endforelse

        @if ($claims->hasPages())
            <x-slot name="footer">
                {{ $claims->links() }}
            </x-slot>
        @endif
    </x-table>
</x-app-layout>
