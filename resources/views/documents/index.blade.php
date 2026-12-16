<x-app-layout>
    <x-slot name="header">{{ __('documents.title') }}</x-slot>

    <x-page-header
        :title="__('documents.title')"
        :subtitle="__('documents.subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('documents.customers.index')">
                {{ __('customers.manage') }}
            </x-button>
            <x-button variant="primary" :href="route('documents.create', ['type' => $activeType !== 'ALL' ? $activeType : 'QUO'])">
                {{ __('documents.create') }}
            </x-button>
        </x-slot>
    </x-page-header>

    {{-- Tabs: ALL | QUO | INV | DN | DO --}}
    <div class="mb-5 border-b border-gray-200">
        <nav class="-mb-px flex flex-wrap gap-2 sm:gap-6" aria-label="Tabs">
            @php
                $tabs = [
                    'ALL' => __('documents.tabs.all'),
                    'QUO' => __('documents.types.QUO'),
                    'INV' => __('documents.types.INV'),
                    'DN' => __('documents.types.DN'),
                    'DO' => __('documents.types.DO'),
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tabLabel)
                @php
                    $isActive = $activeType === $tabKey;
                    $tabUrl = route('modules.documents', array_filter([
                        'type' => $tabKey !== 'ALL' ? $tabKey : null,
                        'search' => $search !== '' ? $search : null,
                        'year' => $selectedYear ?: null,
                        'status' => $selectedStatus ?: null,
                        'all_revisions' => $showAllRevisions ? 1 : null,
                    ]));
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    class="whitespace-nowrap border-b-2 px-2 py-3 text-sm font-medium transition {{ $isActive ? 'border-brand-500 text-brand-600' : 'border-transparent text-ink hover:border-gray-300 hover:text-gray-800' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('modules.documents') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @if ($activeType !== 'ALL')
                <input type="hidden" name="type" value="{{ $activeType }}" />
            @endif

            <div class="md:col-span-4">
                <label for="search" class="block text-xs font-medium text-ink mb-1">{{ __('documents.search_label') }}</label>
                <input
                    id="search"
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="{{ __('documents.search_placeholder') }}"
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
                />
            </div>

            <div class="md:col-span-2">
                <label for="year" class="block text-xs font-medium text-ink mb-1">{{ __('documents.year') }}</label>
                <select id="year" name="year" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('documents.all_years') }}</option>
                    @foreach ($years as $yearOption)
                        <option value="{{ $yearOption }}" @selected((string) $selectedYear === (string) $yearOption)>
                            {{ $yearOption }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-medium text-ink mb-1">{{ __('documents.status') }}</label>
                <select id="status" name="status" class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">{{ __('documents.all_statuses') }}</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>{{ __('status.draft') }}</option>
                    <option value="issued" @selected($selectedStatus === 'issued')>{{ __('status.issued') }}</option>
                    <option value="void" @selected($selectedStatus === 'void')>{{ __('status.void') }}</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center pb-2">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input
                        type="checkbox"
                        name="all_revisions"
                        value="1"
                        @checked($showAllRevisions)
                        class="rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                    />
                    <span>{{ __('documents.show_all_revisions') }}</span>
                </label>
            </div>

            <div class="md:col-span-2 flex gap-2 justify-end">
                <x-button type="submit" variant="primary" size="sm">{{ __('documents.search') }}</x-button>
                <x-button variant="secondary" size="sm" :href="route('modules.documents', $activeType !== 'ALL' ? ['type' => $activeType] : [])">
                    {{ __('documents.reset') }}
                </x-button>
            </div>
        </form>
    </x-card>

    {{-- Table --}}
    <x-card :padding="false">
        <x-table>
            <thead class="bg-gray-50 text-xs uppercase text-ink">
                <tr>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('documents.number') }}</th>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('documents.customer') }}</th>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('documents.subject') }}</th>
                    <th class="px-6 py-3.5 text-left font-semibold">{{ __('documents.date') }}</th>
                    <th class="px-6 py-3.5 text-right font-semibold">{{ __('documents.total') }}</th>
                    <th class="px-6 py-3.5 text-center font-semibold">{{ __('documents.status') }}</th>
                    <th class="px-6 py-3.5 text-right font-semibold">{{ __('documents.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white text-sm">
                @forelse ($documents as $doc)
                    <tr class="hover:bg-gray-50/70 {{ $doc->isVoid() ? 'bg-rose-50/30' : '' }}">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a href="{{ route('documents.show', $doc) }}" class="font-semibold text-brand-600 hover:text-brand-700 {{ $doc->isVoid() ? 'line-through' : '' }}">
                                {{ $doc->full_number }}
                            </a>
                            <div class="mt-0.5 flex items-center gap-1.5">
                                <span class="text-xs text-ink">{{ __('documents.types.' . $doc->doc_type) }}</span>
                                @if ($doc->isSuperseded())
                                    <x-badge status="superseded">{{ __('documents.superseded') }}</x-badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $doc->customer->name }}</div>
                            @if ($doc->reference_no)
                                <div class="text-xs text-ink">{{ __('documents.ref_short') }}: {{ $doc->reference_no }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-700">
                            {{ $doc->subject ?: '—' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-700">
                            {{ $doc->doc_date->format('d/m/Y') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right font-medium text-gray-900">
                            @if ($doc->hasPricing())
                                {{ $currency }} {{ number_format((float) $doc->total, 2) }}
                            @else
                                <span class="text-ink">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <x-badge :status="$doc->status">{{ __('status.' . $doc->status) }}</x-badge>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right space-x-1.5">
                            <x-button variant="secondary" size="xs" :href="route('documents.show', $doc)">
                                {{ __('documents.view') }}
                            </x-button>
                            @can('update', $doc)
                                <x-button variant="secondary" size="xs" :href="route('documents.edit', $doc)">
                                    {{ __('documents.edit') }}
                                </x-button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-ink">
                            {{ __('documents.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>

        @if ($documents->hasPages())
            <div class="border-t border-gray-200 px-6 py-4">
                {{ $documents->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
