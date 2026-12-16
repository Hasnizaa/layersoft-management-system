@php
    $customer = $customer ?? null;
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="md:col-span-2">
        <x-input-label for="name" :value="__('customers.name')" />
        <x-text-input
            id="name"
            name="name"
            type="text"
            class="mt-1 block w-full"
            :value="old('name', $customer?->name)"
            required
        />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="reg_no" :value="__('customers.reg_no')" />
        <x-text-input
            id="reg_no"
            name="reg_no"
            type="text"
            class="mt-1 block w-full"
            :value="old('reg_no', $customer?->reg_no)"
        />
        <x-input-error :messages="$errors->get('reg_no')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="contact_person" :value="__('customers.contact_person')" />
        <x-text-input
            id="contact_person"
            name="contact_person"
            type="text"
            class="mt-1 block w-full"
            :value="old('contact_person', $customer?->contact_person)"
        />
        <x-input-error :messages="$errors->get('contact_person')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('customers.email')" />
        <x-text-input
            id="email"
            name="email"
            type="email"
            class="mt-1 block w-full"
            :value="old('email', $customer?->email)"
        />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" :value="__('customers.phone')" />
        <x-text-input
            id="phone"
            name="phone"
            type="text"
            class="mt-1 block w-full"
            :value="old('phone', $customer?->phone)"
        />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="address" :value="__('customers.address')" />
        <textarea
            id="address"
            name="address"
            rows="3"
            class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
        >{{ old('address', $customer?->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <x-button variant="secondary" :href="route('documents.customers.index')">
        {{ __('documents.cancel') }}
    </x-button>
    <x-button type="submit" variant="primary">
        {{ $submitLabel }}
    </x-button>
</div>
