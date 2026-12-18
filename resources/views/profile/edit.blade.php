<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Profile') }}</h1>
    </x-slot>

    <x-page-header :title="__('Profile')" :subtitle="__('profile.subtitle')" />

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <x-card class="xl:col-span-2">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </x-card>

        <div class="space-y-5">
            <x-card>
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </x-card>

            <x-card>
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
