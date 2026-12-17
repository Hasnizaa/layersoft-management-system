@php
    $resolvedView = view()->exists('layouts.public') ? 'layouts.public' : 'helpdesk.public.create';
@endphp
<x-dynamic-component :component="$resolvedView">
    <div class="space-y-6">
        <!-- Header & Tabs -->
        <div class="border-b border-gray-200/80 pb-6">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ __('helpdesk.support_center') }}</h1>
            <p class="mt-1.5 text-base text-gray-600">{{ __('helpdesk.support_center_desc') }}</p>

            <div class="mt-6 flex items-center gap-2 border-b border-gray-200">
                <a href="{{ route('helpdesk.public.create') }}" class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700">
                    {{ __('helpdesk.tab_submit') }}
                </a>
                <a href="{{ route('helpdesk.track.form') }}" class="border-b-2 border-brand-600 px-4 py-2.5 text-sm font-semibold text-brand-600">
                    {{ __('helpdesk.tab_track') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-base text-emerald-900 shadow-xs">{{ session('status') }}</div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-10">
            <form method="POST" action="{{ route('helpdesk.track.lookup') }}" class="space-y-6">
                @csrf
                <div>
                    <label for="number" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.ticket_number') }} <span class="text-brand-600">*</span></label>
                    <input id="number" name="number" type="text" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('number') }}" required placeholder="LYSM.TKT.26.001" />
                    <x-input-error :messages="$errors->get('number')" class="mt-1.5" />
                </div>
                <div>
                    <label for="requester_email" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.email') }} <span class="text-brand-600">*</span></label>
                    <input id="requester_email" name="requester_email" type="email" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('requester_email') }}" required placeholder="nama@contoh.com" />
                    <x-input-error :messages="$errors->get('requester_email')" class="mt-1.5" />
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full h-14 inline-flex items-center justify-center rounded-xl bg-brand-600 px-8 py-4 text-base font-semibold text-white shadow-md hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-all">
                        {{ __('helpdesk.send_tracking_link') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-dynamic-component>
