@php
    $resolvedView = view()->exists('layouts.public') ? 'layouts.public' : 'helpdesk.public.create';
@endphp
<x-dynamic-component :component="$resolvedView">
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-8 sm:p-12 text-center space-y-6">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 shadow-inner">
                <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </div>

            <div class="space-y-2">
                <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ __('helpdesk.ticket_received') }}</h1>
                <p class="text-base text-gray-600 max-w-lg mx-auto">{{ __('helpdesk.ticket_received_message') }}</p>
            </div>

            @if ($submitted && $number)
                <div class="max-w-xl mx-auto rounded-2xl border border-gray-200 bg-gray-50/70 p-6 text-left space-y-4 shadow-2xs" x-data="{ copied: false }">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('helpdesk.ticket_number') }}</p>
                        <div class="mt-1 flex items-center justify-between gap-4">
                            <span class="text-2xl font-bold font-mono text-gray-900">{{ $number }}</span>
                            <button @click="navigator.clipboard.writeText('{{ $number }}'); copied = true; setTimeout(() => copied = false, 2000)" class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition-colors">
                                <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375V9.375a9.06 9.06 0 00-1.5-.124m-6 10.5h6m-6-3h6" />
                                </svg>
                                <span x-text="copied ? '{{ __('helpdesk.copy_success') }}' : '{{ __('helpdesk.copy') }}'"></span>
                            </button>
                        </div>
                    </div>

                    @if ($trackUrl)
                        <div class="pt-3 border-t border-gray-200/80">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1.5">{{ __('helpdesk.track_link_note') }}</p>
                            <a href="{{ $trackUrl }}" class="block text-sm font-medium text-brand-600 hover:text-brand-700 break-all underline bg-white p-3 rounded-xl border border-gray-200/80">
                                {{ $trackUrl }}
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <p class="text-sm text-gray-500">{{ __('helpdesk.no_submission') }}</p>
            @endif

            <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
                @if ($trackUrl)
                    <a href="{{ $trackUrl }}" class="w-full sm:w-auto h-14 inline-flex items-center justify-center rounded-xl bg-brand-600 px-8 py-4 text-base font-semibold text-white shadow-md hover:bg-brand-700 transition-all">
                        {{ __('helpdesk.jejak_tiket') }}
                    </a>
                @endif
                <a href="{{ route('helpdesk.public.create') }}" class="w-full sm:w-auto h-14 inline-flex items-center justify-center rounded-xl bg-white border border-gray-300 px-8 py-4 text-base font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition-all">
                    {{ __('helpdesk.submit_another') }}
                </a>
            </div>
        </div>
    </div>
</x-dynamic-component>
