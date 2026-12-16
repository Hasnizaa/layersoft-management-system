@php
    $isEdit = isset($memo) && $memo;
    $mode = $mode ?? ($isEdit && $memo->isCreated() ? 'create' : 'upload');
    $refValue = old('ref_no', $isEdit ? $memo->ref_no : ($generatedRefNo ?? ''));
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="ref_no" :value="__('memos.ref_no')" />
            <x-text-input id="ref_no" name="ref_no" type="text" class="mt-1.5 block w-full" :value="$refValue" required />
            <p class="mt-1 text-xs text-muted">{{ $mode === 'create' ? __('memos.ref_no_auto_hint') : __('memos.ref_no_hint') }}</p>
            <x-input-error :messages="$errors->get('ref_no')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="memo_date" :value="__('memos.date')" />
            <x-text-input id="memo_date" name="memo_date" type="date" class="mt-1.5 block w-full" :value="old('memo_date', $isEdit ? $memo->memo_date->format('Y-m-d') : now()->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('memo_date')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="title" :value="__('memos.memo_title')" />
            <x-text-input id="title" name="title" type="text" class="mt-1.5 block w-full" :value="old('title', $memo->title ?? '')" required />
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="category" :value="__('memos.category')" />
            <select
                id="category"
                name="category"
                required
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
            >
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', $memo->category ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="description" :value="__('memos.description_optional')" />
        <textarea
            id="description"
            name="description"
            rows="2"
            class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
        >{{ old('description', $memo->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    @if ($mode === 'create')
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="to" :value="__('memos.to')" />
                <x-text-input id="to" name="to" type="text" class="mt-1.5 block w-full" :value="old('to', $memo->to ?? __('memos.default_to'))" required />
                <x-input-error :messages="$errors->get('to')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="from" :value="__('memos.from')" />
                <x-text-input id="from" name="from" type="text" class="mt-1.5 block w-full" :value="old('from', $memo->from ?? config('company.name'))" required />
                <x-input-error :messages="$errors->get('from')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="body" :value="__('memos.content')" />
            <input id="body" type="hidden" name="body" value="{{ old('body', $memo->body ?? '') }}">
            <trix-editor input="body" class="memo-trix mt-1.5 block w-full rounded-lg border-gray-300 bg-white shadow-sm min-h-[260px] prose prose-sm max-w-none"></trix-editor>
            <p class="mt-1 text-xs text-muted">{{ __('memos.content_hint') }}</p>
            <x-input-error :messages="$errors->get('body')" class="mt-2" />
        </div>

        @once
            <link rel="stylesheet" href="https://unpkg.com/trix@2.1.8/dist/trix.css">
            <script src="https://unpkg.com/trix@2.1.8/dist/trix.umd.min.js"></script>
            <style>
                trix-toolbar .trix-button-group--file-tools { display: none !important; }
                .memo-trix { min-height: 260px; }
                .memo-trix.trix-content { padding: 0.75rem; }
            </style>
            <script>
                document.addEventListener('trix-file-accept', function (e) { e.preventDefault(); });
            </script>
        @endonce
    @else
        <div>
            <x-input-label for="file" :value="$isEdit ? __('memos.replace_file_optional') : __('memos.file_upload_label')" />
            <input
                id="file"
                name="file"
                type="file"
                accept=".pdf,.doc,.docx"
                @required(! $isEdit)
                class="mt-1.5 block w-full text-sm text-ink file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-600 hover:file:bg-brand-100"
            />
            @if ($isEdit)
                <p class="mt-1 text-xs text-muted">{{ __('memos.replace_file_hint') }}</p>
            @endif
            <x-input-error :messages="$errors->get('file')" class="mt-2" />
        </div>
    @endif

    <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-5">
        <x-button variant="secondary" :href="route('admin.memos.index')">
            {{ __('Cancel') }}
        </x-button>
        <x-button variant="primary" type="submit">
            {{ $isEdit ? __('memos.update') : ($mode === 'create' ? __('memos.create_action') : __('memos.upload_action')) }}
        </x-button>
    </div>
</div>
