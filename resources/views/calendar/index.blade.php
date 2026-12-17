<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('calendar.title') }}</h1>
    </x-slot>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ __('calendar.title') }}</h2>
            <p class="mt-1 text-sm text-ink">{{ __('calendar.subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                {{ __('calendar.open_google') }}
            </a>
            @if(auth()->user()->is_admin)
                <x-button variant="primary" type="button" onclick="window.dispatchEvent(new CustomEvent('open-calendar-create'))">
                    {{ __('calendar.add_event') }}
                </x-button>
            @endif
        </div>
    </div>

    <div x-data="{
            tab: 'system',
            embedUrl: @js($googleCalendarEmbedUrl),
            googleLoaded: false,
            calendarFilters: (window.__layersoftCalendarGetFilters ? window.__layersoftCalendarGetFilters() : @js(['leave' => true, 'meeting' => true, 'event' => true, 'holiday' => true, 'deadline' => true, 'project' => true, 'milestone' => true, 'card' => false])),
            init() {
                if (window.__layersoftCalendarGetFilters) this.calendarFilters = window.__layersoftCalendarGetFilters();
                this.notifySystemShown();
            },
            toggleCalendarType(type) {
                this.calendarFilters[type] = !this.calendarFilters[type];
                if (window.__layersoftCalendarSetFilters) window.__layersoftCalendarSetFilters(this.calendarFilters);
            },
            showSystem() {
                this.tab = 'system';
                this.notifySystemShown();
            },
            showGoogle() {
                this.tab = 'google';
                this.googleLoaded = true;
            },
            notifySystemShown() {
                this.$nextTick(() => {
                    requestAnimationFrame(() => {
                        window.dispatchEvent(new Event('calendar-system-shown'));
                    });
                });
            },
        }" class="space-y-4">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex gap-6" aria-label="Tabs">
                <button type="button" @click="showSystem()"
                    :class="tab==='system' ? 'border-brand-500 text-brand-600' : 'border-transparent text-ink hover:text-gray-900 hover:border-gray-300'"
                    class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium">
                    {{ __('calendar.system_tab') }}
                </button>
                <button type="button" @click="showGoogle()"
                    :class="tab==='google' ? 'border-brand-500 text-brand-600' : 'border-transparent text-ink hover:text-gray-900 hover:border-gray-300'"
                    class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium">
                    {{ __('calendar.google_tab') }}
                </button>
            </nav>
        </div>

        <div x-show="tab==='system'" x-cloak>
            <x-card :padding="false" class="p-4 sm:p-5">
                @php
                    $legendTypes = ['leave' => 'calendar.types.leave']
                        + collect($eventTypes)->map(fn ($labelKey, $type) => [$type => $labelKey])->collapse()->all()
                        + [
                            'project' => 'calendar.types.project',
                            'milestone' => 'calendar.types.milestone',
                            'card' => 'calendar.types.card',
                        ];
                @endphp
                <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-ink">
                    <span class="font-medium text-gray-700">{{ __('calendar.filter_types') }}:</span>
                    @foreach($legendTypes as $type => $labelKey)
                        <label class="inline-flex cursor-pointer items-center gap-1.5">
                            <input type="checkbox" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                                   :checked="!!calendarFilters[@js($type)]"
                                   @change="toggleCalendarType(@js($type))">
                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $colors[$type] ?? '#6b7280' }}"></span>
                            <span :class="calendarFilters[@js($type)] ? 'text-gray-800' : 'text-muted line-through'">{{ __($labelKey) }}</span>
                        </label>
                    @endforeach
                </div>
                <div id="layersoft-calendar"
                     data-events-url="{{ route('calendar.events') }}"
                     data-locale="{{ app()->getLocale() }}"
                     data-is-admin="{{ auth()->user()->is_admin ? '1' : '0' }}"
                     data-store-url="{{ route('admin.calendar-events.store') }}"
                     data-update-url-template="{{ url('/admin/calendar-events/__ID__') }}"
                     data-destroy-url-template="{{ url('/admin/calendar-events/__ID__') }}"
                     data-csrf="{{ csrf_token() }}"
                     data-google-url="{{ $googleCalendarUrl }}"
                     class="min-h-[650px]"></div>
            </x-card>
        </div>

        <div x-show="tab==='google'" x-cloak>
            <x-card :padding="false" class="p-4 sm:p-5">
                @if ($googleCalendarEmbedUrl !== '')
                    <div class="rounded-lg overflow-hidden border border-gray-200 bg-white">
                        <iframe
                            :src="googleLoaded ? embedUrl : null"
                            style="border:0" width="100%" height="700" frameborder="0" scrolling="no"
                            title="{{ __('calendar.google_tab') }}"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                @else
                    <div class="max-w-2xl">
                        <h3 class="text-base font-semibold text-gray-900">{{ __('calendar.embed_not_configured') }}</h3>
                        <p class="mt-2 text-sm text-ink">{{ __('calendar.embed_help_intro') }}</p>
                        @if(auth()->user()->is_admin)
                            <ol class="mt-3 list-decimal list-inside space-y-1.5 text-sm text-ink">
                                <li>{{ __('calendar.embed_step_1') }}</li>
                                <li>{{ __('calendar.embed_step_2') }}</li>
                                <li>{{ __('calendar.embed_step_3') }}</li>
                                <li>{{ __('calendar.embed_step_4') }}</li>
                            </ol>
                            <p class="mt-4 text-xs text-muted">{{ __('calendar.embed_env_note') }}</p>
                        @endif
                        <div class="mt-5">
                            <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">
                                {{ __('calendar.open_google') }}
                            </a>
                        </div>
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    {{-- Event detail modal --}}
    <div id="calendar-detail-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-gray-900/40" data-close-detail></div>
        <div class="relative mx-auto mt-16 w-full max-w-lg rounded-2xl bg-white shadow-xl border border-gray-200 p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p id="detail-type" class="text-xs font-semibold uppercase tracking-wide text-brand-600"></p>
                    <h3 id="detail-title" class="mt-1 text-lg font-semibold text-gray-900"></h3>
                </div>
                <button type="button" data-close-detail class="rounded-lg p-1.5 text-muted hover:bg-gray-100 hover:text-gray-900" aria-label="{{ __('Close') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-xs font-medium uppercase text-muted">{{ __('calendar.when') }}</dt><dd id="detail-when" class="mt-0.5 text-gray-900"></dd></div>
                <div id="detail-location-row" class="hidden"><dt class="text-xs font-medium uppercase text-muted">{{ __('calendar.location') }}</dt><dd id="detail-location" class="mt-0.5 text-gray-900"></dd></div>
                <div id="detail-description-row" class="hidden"><dt class="text-xs font-medium uppercase text-muted">{{ __('calendar.description') }}</dt><dd id="detail-description" class="mt-0.5 text-ink whitespace-pre-line"></dd></div>
            </dl>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                <a id="detail-google-link" href="#" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 text-sm font-medium text-brand-600 hover:text-brand-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                    {{ __('calendar.add_to_google') }}
                </a>
                <div id="detail-admin-actions" class="hidden items-center gap-2">
                    <button type="button" id="detail-edit-btn" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Edit') }}</button>
                    <form id="detail-delete-form" method="POST" action="#" onsubmit="return confirm(@js(__('calendar.confirm_delete')));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-100">{{ __('Delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->is_admin)
    {{-- Create/Edit event modal --}}
    <div id="calendar-event-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-gray-900/40" data-close-event></div>
        <div class="relative mx-auto mt-10 w-full max-w-2xl rounded-2xl bg-white shadow-xl border border-gray-200 p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-4 mb-5">
                <div>
                    <h3 id="event-modal-title" class="text-lg font-semibold text-gray-900">{{ __('calendar.add_event') }}</h3>
                    <p class="mt-1 text-sm text-ink">{{ __('calendar.event_form_subtitle') }}</p>
                </div>
                <button type="button" data-close-event class="rounded-lg p-1.5 text-muted hover:bg-gray-100 hover:text-gray-900">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="calendar-event-form" method="POST" action="{{ route('admin.calendar-events.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" id="event-form-method" value="POST">

                <div>
                    <x-input-label for="ev_title" :value="__('calendar.event_title')" />
                    <x-text-input id="ev_title" name="title" type="text" class="mt-1.5 block w-full" required maxlength="255" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="ev_type" :value="__('calendar.type')" />
                        <select id="ev_type" name="type" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach($eventTypes as $key => $labelKey)
                                <option value="{{ $key }}">{{ __($labelKey) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="ev_location" :value="__('calendar.location')" />
                        <x-text-input id="ev_location" name="location" type="text" class="mt-1.5 block w-full" maxlength="255" />
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input id="ev_all_day" name="all_day" type="checkbox" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                    <label for="ev_all_day" class="text-sm text-gray-700">{{ __('calendar.all_day') }}</label>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="ev_start_at" :value="__('calendar.start')" />
                        <x-text-input id="ev_start_at" name="start_at" type="datetime-local" class="mt-1.5 block w-full" required />
                    </div>
                    <div>
                        <x-input-label for="ev_end_at" :value="__('calendar.end')" />
                        <x-text-input id="ev_end_at" name="end_at" type="datetime-local" class="mt-1.5 block w-full" />
                    </div>
                </div>

                <div>
                    <x-input-label for="ev_description" :value="__('calendar.description')" />
                    <textarea id="ev_description" name="description" rows="3" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
                    <x-button variant="secondary" type="button" data-close-event>{{ __('Cancel') }}</x-button>
                    <x-button variant="primary" type="submit">{{ __('Save') }}</x-button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <script>
        window.__calendarI18n = @js([
            'today' => __('calendar.today'),
            'month' => __('calendar.month'),
            'week' => __('calendar.week'),
            'list' => __('calendar.list'),
            'allDay' => __('calendar.all_day'),
            'noEvents' => __('calendar.no_events'),
            'types' => [
                'leave' => __('calendar.types.leave'),
                'meeting' => __('calendar.types.meeting'),
                'event' => __('calendar.types.event'),
                'holiday' => __('calendar.types.holiday'),
                'deadline' => __('calendar.types.deadline'),
            ],
        ]);
    </script>
</x-app-layout>
