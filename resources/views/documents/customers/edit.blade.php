<x-app-layout>
    <x-slot name="header">{{ __('customers.edit_title') }}</x-slot>

    <x-page-header
        :title="__('customers.edit_title')"
        :subtitle="$customer->name"
    >
        <x-slot name="actions">
            <x-button variant="secondary" :href="route('documents.customers.index')">
                {{ __('documents.back') }}
            </x-button>
        </x-slot>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('documents.customers.update', $customer) }}">
            @csrf
            @method('PUT')
            @include('documents.customers._form', [
                'customer' => $customer,
                'submitLabel' => __('customers.update'),
            ])
        </form>
    </x-card>
</x-app-layout>
