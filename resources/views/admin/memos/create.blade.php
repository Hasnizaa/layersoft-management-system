<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('memos.manage_title') }}</h1>
    </x-slot>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ $mode === 'create' ? __('memos.create_title') : __('memos.upload_title') }}</h2>
            <p class="mt-1 text-sm text-ink">{{ $mode === 'create' ? __('memos.create_subtitle') : __('memos.upload_subtitle') }}</p>
        </div>
    </div>

    <div class="max-w-4xl space-y-4">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 shadow-sm">
            <a href="{{ route('admin.memos.create', ['mode' => 'upload']) }}"
               class="rounded-md px-4 py-2 text-sm font-medium {{ $mode === 'upload' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                {{ __('memos.mode_upload') }}
            </a>
            <a href="{{ route('admin.memos.create', ['mode' => 'create']) }}"
               class="rounded-md px-4 py-2 text-sm font-medium {{ $mode === 'create' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                {{ __('memos.mode_create') }}
            </a>
        </div>

        <x-card>
            <form method="POST" action="{{ route('admin.memos.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">
                @include('admin.memos._form', ['memo' => null, 'mode' => $mode, 'generatedRefNo' => $generatedRefNo])
            </form>
        </x-card>
    </div>
</x-app-layout>
