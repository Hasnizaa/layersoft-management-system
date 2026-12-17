<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('projects.title') }}</h1>
    </x-slot>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ __('projects.title') }}</h2>
            <p class="mt-1 text-sm text-ink">{{ __('projects.subtitle') }}</p>
        </div>
        @if($canCreate)
            <div x-data>
                <x-button variant="primary" type="button" x-on:click="$dispatch('open-modal', 'create-board')">
                    {{ __('projects.create_board') }}
                </x-button>
            </div>
        @endif
    </div>

    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 shadow-sm">
            <a href="{{ route('modules.project', ['tab' => 'active', 'search' => $search, 'status' => $statusFilter, 'health' => $healthFilter, 'sort' => $sort]) }}"
               class="rounded-md px-4 py-2 text-sm font-medium {{ !$archived ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                {{ __('projects.active') }}
            </a>
            <a href="{{ route('modules.project', ['tab' => 'archived', 'search' => $search, 'status' => $statusFilter, 'health' => $healthFilter, 'sort' => $sort]) }}"
               class="rounded-md px-4 py-2 text-sm font-medium {{ $archived ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                {{ __('projects.archived') }}
            </a>
        </div>
        <form method="GET" action="{{ route('modules.project') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <input type="hidden" name="tab" value="{{ $archived ? 'archived' : 'active' }}">
            <x-text-input name="search" :value="$search" :placeholder="__('projects.search_placeholder')" class="w-full sm:w-56" />
            <select name="status" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" aria-label="{{ __('projects.status') }}">
                <option value="">{{ __('projects.all_statuses') }}</option>
                @foreach($boardStatuses as $key => $statusOption)
                    <option value="{{ $key }}" @selected($statusFilter === $key)>{{ __($statusOption['label_key'] ?? 'projects.status.'.$key) }}</option>
                @endforeach
            </select>
            <select name="health" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" aria-label="{{ __('projects.health') }}">
                <option value="">{{ __('projects.all_health') }}</option>
                @foreach($healthColors as $key => $healthOption)
                    <option value="{{ $key }}" @selected($healthFilter === $key)>{{ __($healthOption['label_key'] ?? 'projects.health.'.$key) }}</option>
                @endforeach
            </select>
            <select name="sort" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" aria-label="{{ __('projects.sort_by') }}">
                <option value="end_date" @selected($sort === 'end_date')>{{ __('projects.sort_end_date') }}</option>
                <option value="name" @selected($sort === 'name')>{{ __('projects.sort_name') }}</option>
                <option value="updated_at" @selected($sort === 'updated_at')>{{ __('projects.sort_updated') }}</option>
            </select>
            <x-button variant="secondary" type="submit">{{ __('Search') }}</x-button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($boards as $board)
            <a href="{{ route('projects.boards.show', $board) }}" class="group block rounded-2xl border border-gray-200 bg-white shadow-sm hover:shadow-md transition overflow-hidden">
                <div class="h-20 px-4 py-3 flex items-start justify-between" style="background-color: {{ $board->colorHex() }}; color: {{ $board->textHex() }};">
                    <h3 class="text-base font-semibold line-clamp-2">{{ $board->name }}</h3>
                    @if($board->is_archived)
                        <span class="rounded-md bg-black/20 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">{{ __('projects.archived') }}</span>
                    @endif
                </div>
                <div class="p-4">
                    @php
                        $summary = $boardProgress[$board->id] ?? null;
                        $statusOption = $boardStatuses[$board->status] ?? $boardStatuses['active'] ?? null;
                    @endphp
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        @if($statusOption)
                            <span class="inline-flex items-center rounded-md px-2 py-0.5 font-semibold text-white" style="background-color: {{ $statusOption['hex'] ?? '#2563eb' }};">
                                {{ __($statusOption['label_key'] ?? 'projects.status.'.$board->status) }}
                            </span>
                        @endif
                        @if($board->start_date || $board->end_date)
                            <span class="font-medium text-gray-700">
                                {{ $board->start_date?->format('d M Y') ?? '—' }} &ndash; {{ $board->end_date?->format('d M Y') ?? '—' }}
                            </span>
                        @endif
                        @if($summary)
                            <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 font-semibold text-white" style="background-color: {{ $summary['health_hex'] }};">
                                <span class="h-1.5 w-1.5 rounded-full bg-white/80"></span>
                                {{ __($healthColors[$summary['health']]['label_key'] ?? 'projects.health.'.$summary['health']) }}
                            </span>
                        @endif
                    </div>
                    @if($board->description)
                        <p class="mt-2 text-sm text-ink line-clamp-2">{{ $board->description }}</p>
                    @else
                        <p class="mt-2 text-sm text-muted">{{ __('projects.no_description') }}</p>
                    @endif
                    @if($summary)
                        <div class="mt-3">
                            <div class="flex items-center justify-between text-[11px] font-medium text-gray-700">
                                <span>{{ __('projects.progress') }}</span>
                                <span>{{ $summary['done_cards'] }}/{{ $summary['total_cards'] }} &middot; {{ $summary['progress_percent'] }}%</span>
                            </div>
                            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-200">
                                <div class="h-full rounded-full" style="width: {{ $summary['progress_percent'] }}%; background-color: {{ $summary['health_hex'] }};"></div>
                            </div>
                            @if($summary['days_label'])
                                <p class="mt-1.5 text-[11px] text-muted">{{ $summary['days_label'] }}</p>
                            @endif
                        </div>
                    @endif
                    <div class="mt-4 flex items-center justify-between text-xs text-ink">
                        <span>{{ trans_choice('projects.cards_count', (int) $board->active_cards_count, ['count' => (int) $board->active_cards_count]) }}</span>
                        <span>{{ trans_choice('projects.members_count', (int) $board->members_count, ['count' => (int) $board->members_count]) }}</span>
                    </div>
                </div>
            </a>
        @empty
            <div class="sm:col-span-2 xl:col-span-3">
                <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-gray-300 bg-white/70 px-6 py-14 text-center">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v12.5H3.75V6.75Zm4.5 0v12.5m0-9.75h9" />
                        </svg>
                    </div>
                    <p class="mt-4 text-base font-semibold text-gray-900">{{ __('projects.no_boards') }}</p>
                    @if($canCreate)
                        <p class="mt-1 max-w-sm text-sm text-ink">{{ __('projects.create_board_subtitle') }}</p>
                        <x-button variant="primary" size="lg" type="button" class="mt-5"
                                  x-on:click="$dispatch('open-modal', 'create-board')">
                            {{ __('projects.create_first_board') }}
                        </x-button>
                    @else
                        <p class="mt-1 max-w-sm text-sm text-ink">{{ __('projects.no_board_access') }}</p>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    @if($boards->hasPages())
        <div class="mt-6">{{ $boards->links() }}</div>
    @endif

    @if($canCreate)
        <x-modal name="create-board" focusable>
            <form method="POST" action="{{ route('projects.boards.store') }}" class="p-6"
                  x-data="{ template: @js(old('template', 'basic')), saving: false }"
                  x-on:submit="saving = true">
                @csrf
                <h2 class="text-lg font-semibold text-gray-900">{{ __('projects.create_board') }}</h2>
                <p class="mt-1 text-sm text-ink">{{ __('projects.create_board_subtitle') }}</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <x-input-label for="board_name" :value="__('projects.board_name')" />
                        <x-text-input id="board_name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name')" required maxlength="120" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="board_description" :value="__('projects.description')" />
                        <textarea id="board_description" name="description" rows="2" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label :value="__('projects.board_color')" />
                            <x-color-picker name="color" :colors="$boardColors" :selected="old('color', 'brand')"
                                            :label="__('projects.board_color')" class="mt-2" />
                            <x-input-error :messages="$errors->get('color')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label :value="__('projects.template')" />
                            <div class="mt-2 grid grid-cols-2 gap-2" role="radiogroup" aria-label="{{ __('projects.template') }}">
                                @foreach($templates as $key => $tpl)
                                    <label
                                        class="cursor-pointer rounded-xl border p-3 text-sm transition focus-within:ring-2 focus-within:ring-brand-500 focus-within:ring-offset-2"
                                        :class='template === @js($key) ? "border-brand-500 bg-brand-50" : "border-gray-200 bg-white hover:border-brand-300"'
                                    >
                                        <input type="radio" name="template" value="{{ $key }}" class="sr-only" x-model="template" @checked(old('template', 'basic') === $key)>
                                        <span class="flex items-center justify-between gap-1 font-medium text-gray-900">
                                            {{ __($tpl['label_key']) }}
                                            <svg x-show='template === @js($key)' x-cloak class="h-4 w-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                                            </svg>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('template')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label :value="__('projects.project_timeline')" />
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <div>
                                    <x-input-label for="board_start_date" :value="__('projects.start_date')" />
                                    <x-text-input id="board_start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date')" />
                                    <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="board_end_date" :value="__('projects.end_date')" />
                                    <x-text-input id="board_end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date')" />
                                    <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
                                </div>
                            </div>
                            <div class="mt-2">
                                <x-input-label for="board_status" :value="__('projects.status')" />
                                <select id="board_status" name="status" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    @foreach($boardStatuses as $key => $statusOption)
                                        <option value="{{ $key }}" @selected(old('status', 'active') === $key)>{{ __($statusOption['label_key'] ?? 'projects.status.'.$key) }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                    <div>
                        <x-input-label :value="__('projects.initial_members')" />
                        <div class="mt-2 max-h-40 overflow-y-auto rounded-lg border border-gray-200 p-3 space-y-2">
                            @foreach($users->where('id', '!=', auth()->id()) as $user)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="member_ids[]" value="{{ $user->id }}" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                                        @checked(in_array($user->id, old('member_ids', [])))>
                                    <span>{{ $user->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ __('projects.initial_members_hint') }}</p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close')" x-bind:disabled="saving">{{ __('Cancel') }}</x-button>
                    <x-button variant="primary" type="submit" x-bind:disabled="saving" x-bind:aria-busy="saving">
                        <svg x-show="saving" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                        </svg>
                        <span x-show="!saving">{{ __('projects.create_board') }}</span>
                        <span x-show="saving" x-cloak>{{ __('projects.saving') }}</span>
                    </x-button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
