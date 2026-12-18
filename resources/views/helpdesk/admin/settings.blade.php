<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('helpdesk.settings') }}</h1>
    </x-slot>

    <x-page-header :title="__('helpdesk.settings')" :subtitle="__('helpdesk.settings_subtitle')" />

    <div class="max-w-5xl space-y-5">
        <x-card>
            <x-slot name="header">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.public_form') }}</h2>
            </x-slot>

            <p class="text-sm text-muted">{{ __('helpdesk.public_form_help') }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <input type="text" readonly value="{{ $publicUrl }}" class="block w-full max-w-xl rounded-control border-gray-200 bg-gray-50 text-sm" id="helpdesk-public-url">
                <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('helpdesk-public-url').value)" class="inline-flex items-center rounded-control border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition-ui hover:bg-gray-50">{{ __('helpdesk.copy') }}</button>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-control border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition-ui hover:bg-gray-50">{{ __('helpdesk.open') }}</a>
            </div>
        </x-card>

        <x-card>
            <x-slot name="header">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.categories') }}</h2>
            </x-slot>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 pr-3">EN</th>
                            <th class="py-2 pr-3">BM</th>
                            <th class="py-2 pr-3">{{ __('helpdesk.sort') }}</th>
                            <th class="py-2 pr-3">{{ __('helpdesk.active') }}</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($categories as $category)
                            <tr>
                                <form method="POST" action="{{ route('admin.helpdesk.categories.update', $category) }}">
                                    @csrf
                                    <td class="py-2 pr-3"><input name="name_en" value="{{ $category->name_en }}" class="w-full rounded-control border-gray-300 text-sm" required></td>
                                    <td class="py-2 pr-3"><input name="name_ms" value="{{ $category->name_ms }}" class="w-full rounded-control border-gray-300 text-sm" required></td>
                                    <td class="py-2 pr-3"><input name="sort_order" type="number" min="0" value="{{ $category->sort_order }}" class="w-24 rounded-control border-gray-300 text-sm"></td>
                                    <td class="py-2 pr-3"><input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-gray-300 text-brand-600 focus:ring-brand-500"></td>
                                    <td class="py-2"><x-button variant="primary" size="sm">{{ __('helpdesk.save') }}</x-button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 border-t border-gray-100 pt-4">
                <h3 class="mb-2 text-sm font-medium text-gray-900">{{ __('helpdesk.add_category') }}</h3>
                <form method="POST" action="{{ route('admin.helpdesk.categories.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    @csrf
                    <x-text-input name="name_en" placeholder="English name" class="w-full" required />
                    <x-text-input name="name_ms" placeholder="Nama BM" class="w-full" required />
                    <x-text-input name="sort_order" type="number" min="0" value="0" class="w-full" />
                    <x-button variant="primary" type="submit" class="justify-center">{{ __('helpdesk.add') }}</x-button>
                </form>
            </div>
        </x-card>

        <x-card>
            <x-slot name="header">
                <h2 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.canned_responses') }}</h2>
            </x-slot>

            <div class="space-y-4">
                @foreach ($cannedResponses as $cr)
                    <div class="rounded-control border border-gray-100 p-4">
                        <form method="POST" action="{{ route('admin.helpdesk.canned.update', $cr) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <x-text-input name="title" :value="$cr->title" class="w-full" required />
                                <x-text-input name="sort_order" type="number" min="0" :value="$cr->sort_order" class="w-full" />
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="is_active" value="1" @checked($cr->is_active) class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                    {{ __('helpdesk.active') }}
                                </label>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <x-textarea name="body_en" label="EN" :value="$cr->body_en" :rows="3" required />
                                <x-textarea name="body_ms" label="BM" :value="$cr->body_ms" :rows="3" required />
                            </div>
                            <div class="flex items-center gap-2">
                                <x-button variant="primary" size="sm">{{ __('helpdesk.save') }}</x-button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('admin.helpdesk.canned.destroy', $cr) }}" class="mt-2" onsubmit="return confirm(@js(__('helpdesk.confirm_delete')));">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 transition-ui hover:text-red-700">{{ __('helpdesk.delete') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 border-t border-gray-100 pt-4">
                <h3 class="mb-2 text-sm font-medium text-gray-900">{{ __('helpdesk.add_canned') }}</h3>
                <form method="POST" action="{{ route('admin.helpdesk.canned.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <x-text-input name="title" :placeholder="__('helpdesk.title_label')" class="w-full" required />
                        <x-text-input name="sort_order" type="number" min="0" value="0" class="w-full" />
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <x-textarea name="body_en" label="EN" placeholder="English reply" :rows="3" required />
                        <x-textarea name="body_ms" label="BM" placeholder="Balasan BM" :rows="3" required />
                    </div>
                    <x-button variant="primary" size="sm">{{ __('helpdesk.add') }}</x-button>
                </form>
            </div>
        </x-card>
    </div>
</x-app-layout>
