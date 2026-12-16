<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('memos.edit_title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('memos.edit_title')"
        :subtitle="$memo->ref_no"
    />

    <x-card class="max-w-4xl">
        <form method="POST" action="{{ route('admin.memos.update', $memo) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="mode" value="{{ $memo->isCreated() ? 'create' : 'upload' }}">
            @include('admin.memos._form', ['memo' => $memo, 'mode' => $memo->isCreated() ? 'create' : 'upload', 'generatedRefNo' => $memo->ref_no])
        </form>
    </x-card>
</x-app-layout>
