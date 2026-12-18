@props(['manageSettingsUrl' => null])

<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('company.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{{ config('company.name') }}<br>
{{ str_replace("\n", ', ', (string) config('company.address')) }}<br>
{{ config('company.phone') }} &middot; {{ config('company.email') }} &middot; {{ config('company.website') }}<br>
&copy; {{ date('Y') }} {{ config('company.name') }}. {{ __('notifications.mail_footer_rights') }}
@isset($manageSettingsUrl)
<br><a href="{{ $manageSettingsUrl }}">{{ __('notifications.manage_settings') }}</a>
@endisset
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
