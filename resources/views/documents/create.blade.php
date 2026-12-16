<x-app-layout>
    <x-slot name="header">{{ __('documents.create') }}</x-slot>

    <x-page-header
        :title="__('documents.create')"
        :subtitle="__('documents.create_subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('modules.documents')">
                {{ __('documents.back') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('documents.store') }}">
            @csrf
            @include('documents._form', [
                'submitLabel' => __('documents.save_draft'),
            ])
        </form>
    </x-card>
</x-app-layout>
