<x-app-layout>
    <x-slot name="header">{{ __('customers.title') }}</x-slot>

    <x-page-header
        :title="__('customers.title')"
        :subtitle="__('customers.subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('modules.documents')">
                {{ __('documents.back_to_documents') }}
            </x-button>
            <x-button variant="primary" :href="route('documents.customers.create')">
                {{ __('customers.add') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('documents.customers.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="{{ __('customers.search_placeholder') }}"
                class="flex-1 rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
            />
            <div class="flex gap-2">
                <x-button type="submit" variant="primary" size="sm">{{ __('documents.search') }}</x-button>
                @if ($search !== '')
                    <x-button variant="secondary" size="sm" :href="route('documents.customers.index')">
                        {{ __('documents.reset') }}
                    </x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-card :padding="false">
        <x-table>
            <thead class="bg-gray-50 text-xs uppercase text-ink">
                <tr>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('customers.name') }}</th>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('customers.contact_person') }}</th>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('customers.contact') }}</th>
                    <th class="px-6 py-3.5 text-center font-semibold">{{ __('customers.documents_count') }}</th>
                    <th class="px-6 py-3.5 text-right font-semibold">{{ __('documents.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white text-sm">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-gray-50/70">
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $customer->name }}</div>
                            @if ($customer->reg_no)
                                <div class="text-xs text-ink">{{ $customer->reg_no }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-700">{{ $customer->contact_person ?: '—' }}</td>
                        <td class="px-6 py-4 text-gray-700">
                            @if ($customer->phone)
                                <div>{{ $customer->phone }}</div>
                            @endif
                            @if ($customer->email)
                                <div class="text-xs text-ink">{{ $customer->email }}</div>
                            @endif
                            @if (! $customer->phone && ! $customer->email)
                                —
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <x-badge status="neutral">{{ $customer->documents_count }}</x-badge>
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                            <x-button variant="secondary" size="xs" :href="route('documents.customers.edit', $customer)">
                                {{ __('documents.edit') }}
                            </x-button>
                            @if ($customer->documents_count === 0)
                                <form method="POST" action="{{ route('documents.customers.destroy', $customer) }}" class="inline" onsubmit="return confirm('{{ __('customers.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger-soft" size="xs">
                                        {{ __('customers.delete') }}
                                    </x-button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-ink">
                            {{ __('customers.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>

        @if ($customers->hasPages())
            <div class="border-t border-gray-200 px-6 py-4">
                {{ $customers->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
