<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('helpdesk.settings') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h3 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.public_form') }}</h3>
                <p class="mt-1 text-sm text-muted">{{ __('helpdesk.public_form_help') }}</p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <input type="text" readonly value="{{ $publicUrl }}" class="block w-full max-w-xl rounded-xl border-gray-200 bg-gray-50 text-sm" id="helpdesk-public-url">
                    <button type="button" onclick="navigator.clipboard && navigator.clipboard.writeText(document.getElementById('helpdesk-public-url').value)" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('helpdesk.copy') }}</button>
                    <a href="{{ $publicUrl }}" target="_blank" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('helpdesk.open') }}</a>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h3 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.categories') }}</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead><tr class="text-left text-xs uppercase tracking-wider text-gray-500"><th class="py-2 pr-3">EN</th><th class="py-2 pr-3">BM</th><th class="py-2 pr-3">{{ __('helpdesk.sort') }}</th><th class="py-2 pr-3">{{ __('helpdesk.active') }}</th><th class="py-2"></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($categories as $category)
                                <tr>
                                    <form method="POST" action="{{ route('admin.helpdesk.categories.update', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <td class="py-2 pr-3"><input name="name_en" value="{{ $category->name_en }}" class="w-full rounded-lg border-gray-200 text-sm" required></td>
                                        <td class="py-2 pr-3"><input name="name_ms" value="{{ $category->name_ms }}" class="w-full rounded-lg border-gray-200 text-sm" required></td>
                                        <td class="py-2 pr-3"><input name="sort_order" type="number" min="0" value="{{ $category->sort_order }}" class="w-24 rounded-lg border-gray-200 text-sm"></td>
                                        <td class="py-2 pr-3"><input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-gray-300 text-brand-600"></td>
                                        <td class="py-2"><x-primary-button>{{ __('helpdesk.save') }}</x-primary-button></td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 border-t border-gray-100 pt-4">
                    <h4 class="text-sm font-medium text-gray-900 mb-2">{{ __('helpdesk.add_category') }}</h4>
                    <form method="POST" action="{{ route('admin.helpdesk.categories.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                        @csrf
                        <input name="name_en" placeholder="English name" class="rounded-xl border-gray-200 text-sm" required>
                        <input name="name_ms" placeholder="Nama BM" class="rounded-xl border-gray-200 text-sm" required>
                        <input name="sort_order" type="number" min="0" value="0" class="rounded-xl border-gray-200 text-sm">
                        <x-primary-button class="justify-center">{{ __('helpdesk.add') }}</x-primary-button>
                    </form>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h3 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.canned_responses') }}</h3>
                <div class="mt-4 space-y-4">
                    @foreach($cannedResponses as $cr)
                        <div class="rounded-xl border border-gray-100 p-4">
                            <form method="POST" action="{{ route('admin.helpdesk.canned.update', $cr) }}" class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <input name="title" value="{{ $cr->title }}" class="rounded-xl border-gray-200 text-sm" required>
                                    <input name="sort_order" type="number" min="0" value="{{ $cr->sort_order }}" class="rounded-xl border-gray-200 text-sm">
                                    <label class="inline-flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="is_active" value="1" @checked($cr->is_active) class="rounded border-gray-300 text-brand-600">{{ __('helpdesk.active') }}</label>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-xs text-muted mb-1">EN</label>
                                        <textarea name="body_en" rows="3" class="block w-full rounded-xl border-gray-200 text-sm" required>{{ $cr->body_en }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-muted mb-1">BM</label>
                                        <textarea name="body_ms" rows="3" class="block w-full rounded-xl border-gray-200 text-sm" required>{{ $cr->body_ms }}</textarea>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-primary-button>{{ __('helpdesk.save') }}</x-primary-button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.helpdesk.canned.destroy', $cr) }}" class="mt-2" onsubmit="return confirm(@js(__('helpdesk.confirm_delete')));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-700">{{ __('helpdesk.delete') }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 border-t border-gray-100 pt-4">
                    <h4 class="text-sm font-medium text-gray-900 mb-2">{{ __('helpdesk.add_canned') }}</h4>
                    <form method="POST" action="{{ route('admin.helpdesk.canned.store') }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <input name="title" placeholder="{{ __('helpdesk.title_label') }}" class="rounded-xl border-gray-200 text-sm" required>
                            <input name="sort_order" type="number" min="0" value="0" class="rounded-xl border-gray-200 text-sm">
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <textarea name="body_en" rows="3" placeholder="English reply" class="rounded-xl border-gray-200 text-sm" required></textarea>
                            <textarea name="body_ms" rows="3" placeholder="Balasan BM" class="rounded-xl border-gray-200 text-sm" required></textarea>
                        </div>
                        <x-primary-button>{{ __('helpdesk.add') }}</x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
