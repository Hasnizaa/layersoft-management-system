<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('memos.manage_title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('memos.manage_title')"
        :subtitle="__('memos.manage_subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('admin.memos.create', ['mode' => 'upload'])">
                {{ __('memos.mode_upload') }}
            </x-button>
            <x-button variant="primary" :href="route('admin.memos.create', ['mode' => 'create'])">
                {{ __('memos.mode_create') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-4">
        <x-card :padding="false" class="p-4">
            <form method="GET" action="{{ route('admin.memos.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                <div class="sm:col-span-5">
                    <x-text-input
                        type="text"
                        name="search"
                        :value="$search"
                        :placeholder="__('memos.search_placeholder')"
                        class="w-full"
                    />
                </div>

                <div class="sm:col-span-3">
                    <select
                        name="category"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                        <option value="">{{ __('memos.all_categories') }}</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <select
                        name="year"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                    >
                        <option value="">{{ __('memos.all_years') }}</option>
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $year === (int) $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 flex items-center gap-2">
                    <x-button variant="primary" type="submit" size="md" class="w-full sm:w-auto">
                        {{ __('memos.search') }}
                    </x-button>
                    @if ($search !== '' || $category !== '' || $year !== null)
                        <x-button variant="secondary" :href="route('admin.memos.index')" size="md">
                            {{ __('memos.reset') }}
                        </x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('memos.ref_no') }}</th>
                    <th class="px-4 py-3.5">{{ __('memos.memo_title') }}</th>
                    <th class="px-4 py-3.5">{{ __('memos.category') }}</th>
                    <th class="px-4 py-3.5">{{ __('memos.date') }}</th>
                    <th class="px-4 py-3.5">{{ __('memos.source') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('memos.actions') }}</th>
                </tr>
            </x-slot>

            @forelse ($memos as $memo)
                <tr class="hover:bg-gray-50/80 transition-colors">
                    <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-800 whitespace-nowrap">
                        {{ $memo->ref_no }}
                    </td>
                    <td class="px-4 py-3.5">
                        <a href="{{ route('memos.show', $memo) }}" class="font-semibold text-gray-900 hover:text-brand-600">
                            {{ $memo->title }}
                        </a>
                        @if ($memo->description)
                            <p class="text-xs text-ink truncate max-w-md">{{ $memo->description }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge status="brand">{{ $memo->category }}</x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-ink whitespace-nowrap">
                        {{ $memo->memo_date->format('d/m/Y') }}
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge :status="$memo->isCreated() ? 'success' : 'gray'">
                            {{ $memo->isCreated() ? __('memos.source_created') : __('memos.source_uploaded') }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-2">
                            <x-button variant="secondary" size="xs" :href="route('memos.show', $memo)">
                                {{ __('memos.view') }}
                            </x-button>
                            <x-button variant="secondary" size="xs" :href="route('memos.download', $memo)">
                                {{ __('memos.download') }}
                            </x-button>
                            <x-button variant="secondary" size="xs" :href="route('admin.memos.edit', $memo)">
                                {{ __('memos.edit') }}
                            </x-button>
                            <form method="POST" action="{{ route('admin.memos.destroy', $memo) }}" onsubmit="return confirm(@js(__('memos.confirm_delete')));">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger-soft" size="xs" type="submit">
                                    {{ __('memos.delete') }}
                                </x-button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-4">
                        <x-empty-state compact icon="folder" :title="__('memos.empty')" />
                    </td>
                </tr>
            @endforelse

            @if ($memos->hasPages())
                <x-slot name="footer">
                    {{ $memos->links() }}
                </x-slot>
            @endif
        </x-table>
    </div>
</x-app-layout>
