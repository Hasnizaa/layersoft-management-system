@props(['manageSettingsUrl' => null])

<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="config('app.url')">
            {{ config('company.name') }}
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            {{ config('company.name') }}
            {{ str_replace("\n", ', ', (string) config('company.address')) }}
            {{ config('company.phone') }} · {{ config('company.email') }} · {{ config('company.website') }}
            © {{ date('Y') }} {{ config('company.name') }}. @lang('notifications.mail_footer_rights')
            @isset($manageSettingsUrl)
                {{ __('notifications.manage_settings') }}: {{ $manageSettingsUrl }}
            @endisset
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
