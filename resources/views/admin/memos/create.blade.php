<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('memos.manage_title') }}</h1>
    </x-slot>

    <x-page-header
        :title="$mode === 'create' ? __('memos.create_title') : __('memos.upload_title')"
        :subtitle="$mode === 'create' ? __('memos.create_subtitle') : __('memos.upload_subtitle')"
    />

    <div class="max-w-4xl space-y-4">
        <x-tabs class="w-fit" :tabs="[
            ['label' => __('memos.mode_upload'), 'href' => route('admin.memos.create', ['mode' => 'upload']), 'active' => $mode === 'upload'],
            ['label' => __('memos.mode_create'), 'href' => route('admin.memos.create', ['mode' => 'create']), 'active' => $mode === 'create'],
        ]" />

        <x-card>
            <form method="POST" action="{{ route('admin.memos.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">
                @include('admin.memos._form', ['memo' => null, 'mode' => $mode, 'generatedRefNo' => $generatedRefNo])
            </form>
        </x-card>
    </div>
</x-app-layout>
