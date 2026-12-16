<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('memos.details') }}</h1>
    </x-slot>

    <x-page-header
        :title="$memo->title"
        :subtitle="$memo->ref_no . ' | ' . __('memos.date') . ': ' . $memo->memo_date->format('d/m/Y')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="Auth::user()->is_admin ? route('admin.memos.index') : route('modules.memo')">
                {{ __('memos.back') }}
            </x-button>
            @if($memo->file_path)
                <x-button variant="primary" :href="route('memos.download', $memo)">
                    {{ __('memos.download') }}
                </x-button>
            @endif
        </x-slot>
    </x-page-header>

    <div class="space-y-6">
        <x-card>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('memos.category') }}</p>
                    <div class="mt-1">
                        <x-badge status="brand">{{ $memo->category }}</x-badge>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('memos.uploaded_by') }}</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">{{ $memo->uploader?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('memos.date') }}</p>
                    <p class="mt-1 text-sm font-medium text-gray-900">{{ $memo->memo_date->format('d/m/Y') }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-muted">{{ __('memos.source') }}</p>
                    <div class="mt-1">
                        <x-badge :status="$memo->isCreated() ? 'success' : 'gray'">
                            {{ $memo->isCreated() ? __('memos.source_created') : __('memos.source_uploaded') }}
                        </x-badge>
                    </div>
                </div>
            </div>

            @if ($memo->description)
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <p class="text-xs font-medium uppercase text-muted">{{ __('memos.description') }}</p>
                    <p class="mt-1 text-sm text-ink whitespace-pre-line">{{ $memo->description }}</p>
                </div>
            @endif
        </x-card>

        @if ($memo->isCreated())
            <x-card>
                <div class="border-b border-gray-100 pb-4 mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 text-sm">
                    <div><span class="text-muted">{{ __('memos.to') }}:</span> <span class="font-medium text-gray-900">{{ $memo->to }}</span></div>
                    <div><span class="text-muted">{{ __('memos.from') }}:</span> <span class="font-medium text-gray-900">{{ $memo->from }}</span></div>
                </div>
                <div class="prose prose-sm max-w-none text-gray-900">
                    {!! $memo->body !!}
                </div>
            </x-card>
        @endif

        @if ($memo->isPdf())
            <x-card :padding="false">
                <div class="border-b border-gray-200 px-5 py-3 flex items-center justify-between bg-gray-50/70">
                    <span class="text-sm font-semibold text-gray-900">{{ __('memos.preview_pdf') }}</span>
                    <a href="{{ route('memos.preview', $memo) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-brand-600 hover:text-brand-700 underline">
                        {{ __('memos.open_new_tab') }}
                    </a>
                </div>
                <iframe
                    src="{{ route('memos.preview', $memo) }}"
                    class="w-full h-[650px] border-0"
                    title="{{ __('memos.preview_pdf') }} - {{ $memo->title }}"
                ></iframe>
            </x-card>
        @elseif ($memo->file_path)
            <x-card>
                <p class="text-sm text-ink">
                    {{ __('memos.preview_unsupported') }}
                </p>
            </x-card>
        @endif
    </div>
</x-app-layout>
