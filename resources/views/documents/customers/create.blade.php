<x-app-layout>
    <x-slot name="header">{{ __('customers.add') }}</x-slot>

    <x-page-header
        :title="__('customers.add')"
        :subtitle="__('customers.create_subtitle')"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('documents.customers.index')">
                {{ __('documents.back') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('documents.customers.store') }}">
            @csrf
            @include('documents.customers._form', ['submitLabel' => __('customers.save')])
        </form>
    </x-card>
</x-app-layout>
