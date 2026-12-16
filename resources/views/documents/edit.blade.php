<x-app-layout>
    <x-slot name="header">{{ __('documents.edit_title', ['number' => $document->full_number]) }}</x-slot>

    <x-page-header
        :title="__('documents.edit_title', ['number' => $document->full_number])"
        :subtitle="__('documents.types.' . $document->doc_type)"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('documents.show', $document)">
                {{ __('documents.back') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('documents.update', $document) }}">
            @csrf
            @method('PUT')
            @include('documents._form', [
                'document' => $document,
                'submitLabel' => __('documents.update_draft'),
            ])
        </form>
    </x-card>
</x-app-layout>
