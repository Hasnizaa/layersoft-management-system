<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('modules.project') }}" class="text-ink hover:text-gray-900 shrink-0" title="{{ __('projects.back_to_boards') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
            </a>
            <h1 class="text-lg font-semibold text-gray-900 truncate">{{ $board->name }}</h1>
            @if($board->is_archived)
                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ __('projects.archived') }}</span>
            @endif
        </div>
    </x-slot>

    <div x-data="projectBoard(@js([
        'boardId' => $board->id,
        'csrf' => csrf_token(),
        'currentUserId' => auth()->id(),
        'isAdmin' => auth()->user()->is_admin,
        'canManageContent' => $canManageContent,
        'canManageBoard' => $canManageBoard,
        'updateBoardUrl' => route('projects.boards.update', $board),
        'boardUrlTemplate' => url('/projects/boards/__ID__'),
        'storeListUrl' => route('projects.boards.lists.store', $board),
        'listMoveTemplate' => url('/projects/lists/__ID__/move'),
        'listUpdateTemplate' => url('/projects/lists/__ID__'),
        'cardStoreTemplate' => url('/projects/lists/__ID__/cards'),
        'cardShowTemplate' => url('/projects/cards/__ID__'),
        'cardUpdateTemplate' => url('/projects/cards/__ID__'),
        'cardDatesTemplate' => url('/projects/cards/__ID__/dates'),
        'cardMoveTemplate' => url('/projects/cards/__ID__/move'),
        'cardArchiveTemplate' => url('/projects/cards/__ID__/archive'),
        'checklistStoreTemplate' => url('/projects/cards/__ID__/checklists'),
        'checklistDeleteTemplate' => url('/projects/checklists/__ID__'),
        'checklistItemStoreTemplate' => url('/projects/checklists/__ID__/items'),
        'checklistItemUpdateTemplate' => url('/projects/checklist-items/__ID__'),
        'checklistItemDeleteTemplate' => url('/projects/checklist-items/__ID__'),
        'commentStoreTemplate' => url('/projects/cards/__ID__/comments'),
        'commentUpdateTemplate' => url('/projects/comments/__ID__'),
        'commentDeleteTemplate' => url('/projects/comments/__ID__'),
        'attachmentStoreTemplate' => url('/projects/cards/__ID__/attachments'),
        'attachmentDeleteTemplate' => url('/projects/attachments/__ID__'),
        'activitiesUrl' => route('projects.boards.activities', $board),
        'filters' => $filters,
        'viewMode' => $viewMode,
        'timelineData' => $timelineData,
        'boardColors' => $boardColors,
        'labelColors' => $labelColors,
        'labels' => $board->labels->map(fn($l) => ['id'=>$l->id,'name'=>$l->name,'color'=>$l->color,'bg'=>$l->colorHex(),'text'=>$l->textHex()])->values(),
        'members' => $board->members->map(fn($m) => ['id'=>$m->id,'name'=>$m->name,'initials'=>collect(preg_split('/\s+/', trim($m->name)) ?: [])->filter()->take(2)->map(fn($p)=>mb_strtoupper(mb_substr($p,0,1)))->implode('')])->values(),
        'i18n' => [
            'saveError' => __('projects.save_error'),
            'saved' => __('projects.saved'),
            'confirmArchiveList' => __('projects.confirm_archive_list'),
            'confirmArchiveCard' => __('projects.confirm_archive_card'),
            'confirmDelete' => __('Delete'),
            'confirmDeleteComment' => __('projects.confirm_delete_comment'),
            'confirmDeleteAttachment' => __('projects.confirm_delete_attachment'),
            'colorByLabel' => __('projects.color_by_label'),
            'colorByList' => __('projects.color_by_list'),
            'duration' => __('projects.duration'),
            'milestones' => __('projects.milestones'),
            'noDateCards' => __('projects.no_date_cards'),
            'noDatedCards' => __('projects.timeline_no_dated_cards'),
            'rangeWarning' => __('projects.card_outside_project_range'),
            'setDate' => __('projects.set_first_date'),
            'today' => __('projects.today'),
            'timelineEmpty' => __('projects.timeline_empty'),
            'activity' => [
                'card.created' => __('projects.activity_card_created'),
                'card.moved' => __('projects.activity_card_moved'),
                'card.completed' => __('projects.activity_card_completed'),
                'card.reopened' => __('projects.activity_card_reopened'),
                'card.dates_changed' => __('projects.activity_dates_changed'),
                'card.due_changed' => __('projects.activity_due_changed'),
                'card.archived' => __('projects.activity_card_archived'),
                'card.restored' => __('projects.activity_card_restored'),
                'card.members_changed' => __('projects.activity_members_changed'),
                'comment.added' => __('projects.activity_comment_added'),
                'attachment.added' => __('projects.activity_attachment_added'),
                'attachment.removed' => __('projects.activity_attachment_removed'),
                'checklist.added' => __('projects.activity_checklist_added'),
                'checklist.removed' => __('projects.activity_checklist_removed'),
                'checklist.item_done' => __('projects.activity_checklist_item_done'),
                'checklist.item_undone' => __('projects.activity_checklist_item_undone'),
            ],
        ],
    ]))" x-init="init()" x-on:keydown.escape.window="if (cardModal.open) closeCard()" class="min-h-[calc(100vh-10rem)]">

        {{-- Toast kanan atas --}}
        <div class="pointer-events-none fixed right-4 top-20 z-[60] flex w-[min(22rem,calc(100vw-2rem))] flex-col gap-2" aria-live="polite">
            <template x-for="t in toasts" :key="t.id">
                <div
                    x-show="t.show"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-x-4"
                    x-transition:enter-end="opacity-100 translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-x-0"
                    x-transition:leave-end="opacity-0 translate-x-4"
                    class="pointer-events-auto flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-lg"
                    :class="t.type === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                >
                    <svg x-show="t.type !== 'error'" class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                    </svg>
                    <svg x-show="t.type === 'error'" class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                    </svg>
                    <span class="flex-1 font-medium" x-text="t.message"></span>
                    <button type="button" class="shrink-0 opacity-60 hover:opacity-100 focus:outline-none" @click="dismissToast(t.id)" aria-label="{{ __('Close') }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- Board header bar --}}
        <div class="mb-4 rounded-2xl border border-gray-200/60 p-4 shadow-sm" style="background: linear-gradient(135deg, {{ $board->colorHex() }} 0%, {{ $board->colorHex() }}e6 100%); color: {{ $board->textHex() }};">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-3 min-w-0">
                    @if($canManageBoard)
                        <form method="POST" action="{{ route('projects.boards.update', $board) }}" class="min-w-0 flex-1">
                            @csrf
                            @method('PATCH')
                            <input name="name" value="{{ old('name', $board->name) }}" maxlength="120"
                                   class="w-full max-w-md rounded-lg border-white/30 bg-black/10 px-3 py-1.5 text-lg font-bold placeholder-white/70 focus:border-current focus:ring-current"
                                   onblur="if(this.value.trim() && this.value !== @js($board->name)) this.form.submit()"
                                   @keydown.enter.prevent="this.form.submit()"
                                   @keydown.escape.prevent='this.value = @js($board->name); this.blur()'>
                        </form>
                    @else
                        <h2 class="text-xl font-bold truncate">{{ $board->name }}</h2>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex -space-x-2 mr-2">
                        @foreach($board->members->take(8) as $member)
                            <div class="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 border-white/40 bg-black/25 text-[10px] font-bold text-white" title="{{ $member->name }}">
                                {{ collect(preg_split('/\s+/', trim($member->name)) ?: [])->filter()->take(2)->map(fn($p)=>mb_strtoupper(mb_substr($p,0,1)))->implode('') }}
                            </div>
                        @endforeach
                    </div>
                    @if($canManageMembers)
                        <button type="button" @click="$dispatch('open-modal','manage-members')" class="inline-flex items-center rounded-lg bg-black/20 px-3 py-2 text-sm font-medium text-white hover:bg-black/30 border border-white/20">
                            {{ __('projects.manage_members') }}
                        </button>
                    @endif
                    @if($canManageBoard)
                        <button type="button" @click="$dispatch('open-modal','board-settings')" class="inline-flex items-center rounded-lg bg-black/20 px-3 py-2 text-sm font-medium text-white hover:bg-black/30 border border-white/20">
                            {{ __('projects.project_settings') }}
                        </button>
                    @endif
                    <button type="button" @click="$dispatch('open-modal','archived-items')" class="inline-flex items-center rounded-lg bg-black/20 px-3 py-2 text-sm font-medium text-white hover:bg-black/30 border border-white/20">
                        {{ __('projects.archived_items') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Ringkasan garis masa, kemajuan dan kesihatan projek --}}
        @php
            $statusConfig = $boardStatuses[$board->status] ?? $boardStatuses['active'] ?? ['label_key' => 'projects.status.active', 'hex' => '#2563eb'];
            $healthKey = 'projects.health.'.$progress['health'];
            $healthLabel = __($healthKey, [], null) !== $healthKey ? __($healthKey) : ucfirst(str_replace('_', ' ', $progress['health']));
        @endphp
        <div class="mb-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center rounded-md px-2.5 py-1 font-semibold text-white" style="background-color: {{ $statusConfig['hex'] ?? '#2563eb' }};">
                    {{ __($statusConfig['label_key'] ?? 'projects.status.active') }}
                </span>
                @if($board->start_date || $board->end_date)
                    <span class="font-medium text-gray-800">
                        {{ $board->start_date?->locale(app()->getLocale())->format('d M Y') ?? '—' }}
                        &ndash;
                        {{ $board->end_date?->locale(app()->getLocale())->format('d M Y') ?? '—' }}
                    </span>
                @endif
                @if($progress['days_label'])
                    <span class="rounded-md bg-gray-100 px-2 py-1 text-gray-700">{{ $progress['days_label'] }}</span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 font-semibold text-white" style="background-color: {{ $progress['health_hex'] }};">
                    <span class="h-2 w-2 rounded-full bg-white/80"></span>{{ $healthLabel }}
                </span>
                @if($progress['overdue_cards'] > 0)
                    <span class="text-red-600">{{ trans_choice('projects.overdue_cards', $progress['overdue_cards'], ['count' => $progress['overdue_cards']]) }}</span>
                @endif
            </div>
            <div class="mt-3 flex items-center justify-between text-xs font-medium text-gray-700">
                <span>{{ __('projects.progress') }}</span>
                <span>{{ $progress['done_cards'] }}/{{ $progress['total_cards'] }} &middot; {{ $progress['progress_percent'] }}%</span>
            </div>
            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-gray-200">
                <div class="h-full rounded-full transition-all" style="width: {{ $progress['progress_percent'] }}%; background-color: {{ $progress['health_hex'] }};"></div>
            </div>
        </div>

        @if($board->description)
            <p class="mb-4 text-sm text-ink px-1">{{ $board->description }}</p>
        @endif

        @php
            $sharedViewQuery = array_filter($filters, fn ($value) => $value !== '');
        @endphp
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 shadow-sm" role="tablist" aria-label="{{ __('projects.view_mode') }}">
                <a href="{{ route('projects.boards.show', ['board' => $board] + $sharedViewQuery + ['view' => 'board']) }}"
                   class="rounded-md px-4 py-2 text-sm font-medium {{ $viewMode === 'board' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                    {{ __('projects.view_board') }}
                </a>
                <a href="{{ route('projects.boards.show', ['board' => $board] + $sharedViewQuery + ['view' => 'timeline']) }}"
                   class="rounded-md px-4 py-2 text-sm font-medium {{ $viewMode === 'timeline' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:text-gray-900' }}">
                    {{ __('projects.view_timeline') }}
                </a>
            </div>
        </div>

        {{-- Filters --}}
        <div class="mb-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="block text-xs font-medium text-muted mb-1">{{ __('projects.search_cards') }}</label>
                    <input type="text" x-model="filters.q" @input.debounce.300ms="applyFilters()" placeholder="{{ __('projects.search_cards_placeholder') }}" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-muted mb-1">{{ __('projects.filter_member') }}</label>
                    <select x-model="filters.member" @change="applyFilters()" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('projects.all_members') }}</option>
                        <option value="me">{{ __('projects.my_cards') }}</option>
                        @foreach($board->members as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-muted mb-1">{{ __('projects.filter_label') }}</label>
                    <select x-model="filters.label" @change="applyFilters()" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('projects.all_labels') }}</option>
                        @foreach($board->labels as $l)
                            <option value="{{ $l->id }}">{{ $l->name ?: __('projects.color_only') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-muted mb-1">{{ __('projects.filter_due') }}</label>
                    <select x-model="filters.due" @change="applyFilters()" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">{{ __('projects.all_due_dates') }}</option>
                        <option value="overdue">{{ __('projects.overdue') }}</option>
                        <option value="week">{{ __('projects.due_this_week') }}</option>
                        <option value="none">{{ __('projects.no_due_date') }}</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="button" @click="clearFilters()" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('projects.clear_filters') }}</button>
                </div>
            </div>
        </div>

        @if($viewMode === 'board')
        {{-- Lists / Kanban --}}
        <div id="board-lists" class="flex gap-4 overflow-x-auto pb-4 items-start" style="scroll-snap-type:x proximity;">
            @foreach($activeLists as $list)
                <div class="board-list shrink-0 w-80 rounded-2xl border border-gray-200 bg-gray-50/90 shadow-sm" data-list-id="{{ $list->id }}" style="scroll-snap-align:start;">
                    <div class="flex items-center justify-between gap-2 px-3 py-3 border-b border-gray-200/80">
                        <div class="flex items-center gap-2 min-w-0 flex-1 list-drag-handle cursor-grab">
                            @if($canManageContent)
                                <form method="POST" action="{{ route('projects.lists.update', $list) }}" class="min-w-0 flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <input name="name" value="{{ $list->name }}" maxlength="120"
                                           class="w-full rounded-md border-transparent bg-transparent px-1.5 py-1 text-sm font-semibold text-gray-900 hover:border-gray-300 focus:border-brand-500 focus:bg-white focus:ring-brand-500"
                                           onblur="if(this.value.trim() && this.value !== @js($list->name)) this.form.submit()"
                                           @keydown.enter.prevent="this.form.submit()"
                                           @keydown.escape.prevent='this.value = @js($list->name); this.blur()'>
                                </form>
                            @else
                                <h3 class="text-sm font-semibold text-gray-900 truncate px-1.5">{{ $list->name }}</h3>
                            @endif
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <span class="rounded-full bg-gray-200 px-2 py-0.5 text-[11px] font-medium text-gray-700">{{ $list->cards->where('is_archived', false)->count() }}</span>
                            @if($list->is_done_list)
                                <span class="rounded-md bg-green-100 px-2 py-0.5 text-[10px] font-semibold text-green-700" title="{{ __('projects.toggle_done_list') }}">{{ __('projects.done') }}</span>
                            @endif
                            @if($canManageBoard)
                                <form method="POST" action="{{ route('projects.lists.update', $list) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_done_list" value="{{ $list->is_done_list ? 0 : 1 }}">
                                    <button type="submit" class="rounded-md p-1 text-muted hover:bg-gray-200 hover:text-gray-700" title="{{ __('projects.toggle_done_list') }}">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    </button>
                                </form>
                            @endif
                            @if($canManageContent)
                                <form method="POST" action="{{ route('projects.lists.archive', $list) }}" onsubmit="return confirm(@js(__('projects.confirm_archive_list')))">
                                    @csrf
                                    <button type="submit" class="rounded-md p-1 text-muted hover:bg-gray-200 hover:text-gray-700" title="{{ __('projects.archive_list') }}">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="card-list min-h-[20px] space-y-2 p-2" data-list-id="{{ $list->id }}">
                        @foreach($list->cards->where('is_archived', false) as $card)
                            @include('projects.partials.card', ['card' => $card, 'canManageContent' => $canManageContent])
                        @endforeach
                    </div>

                    @if($canManageContent)
                        <div class="p-2 pt-0" x-data="{ open: false, title: '' }">
                            <button x-show="!open" @click="open=true; $nextTick(()=> $refs.newCardTitle.focus())" type="button"
                                    class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-sm text-ink hover:bg-gray-200/70 hover:text-gray-900">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                {{ __('projects.add_card') }}
                            </button>
                            <div x-show="open" x-cloak class="rounded-lg border border-gray-200 bg-white p-2 shadow-sm">
                                <textarea x-ref="newCardTitle" x-model="title" rows="2" maxlength="255" placeholder="{{ __('projects.card_title_placeholder') }}"
                                          class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                          @keydown.enter.prevent="if(title.trim()) $refs.addCardForm.submit()"
                                          @keydown.escape.prevent="open=false; title=''"></textarea>
                                <form x-ref="addCardForm" method="POST" action="{{ route('projects.lists.cards.store', $list) }}" class="mt-2 flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="title" :value="title">
                                    <x-button variant="primary" size="sm" type="submit" x-bind:disabled="!title.trim()">{{ __('projects.add_card') }}</x-button>
                                    <button type="button" @click="open=false; title=''" class="text-sm text-ink hover:text-gray-900">{{ __('Cancel') }}</button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            @if($canManageContent)
                <div class="shrink-0 w-80" style="scroll-snap-align:start;" x-data="{ open:false, name:'' }">
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white/60 p-2">
                        <button x-show="!open" @click="open=true; $nextTick(()=> $refs.listName.focus())" type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium text-ink hover:bg-gray-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            {{ __('projects.add_list') }}
                        </button>
                        <div x-show="open" x-cloak class="p-2">
                            <form x-ref="listForm" method="POST" action="{{ route('projects.boards.lists.store', $board) }}">
                                @csrf
                                <x-text-input x-ref="listName" name="name" x-model="name" type="text" class="w-full" :placeholder="__('projects.list_name_placeholder')" maxlength="120" required
                                              @keydown.enter.prevent="if (name.trim()) $refs.listForm.submit()"
                                              @keydown.escape.prevent="open=false; name=''" />
                                <div class="mt-2 flex items-center gap-2">
                                    <x-button variant="primary" size="sm" type="submit">{{ __('projects.add_list') }}</x-button>
                                    <button type="button" @click="open=false; name=''" class="text-sm text-ink hover:text-gray-900">{{ __('Cancel') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
        @endif

        @if($viewMode === 'timeline')
        {{-- Timeline / Gantt --}}
        <div class="mb-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm" x-init="initTimeline()">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-4 text-xs text-ink">
                    <div class="inline-flex rounded-lg border border-gray-200 p-0.5" role="group" aria-label="{{ __('projects.timeline') }}">
                        <template x-for="mode in ['day','week','month']" :key="'zoom-'+mode">
                            <button type="button" @click="setTimelineZoom(mode)"
                                    class="rounded-md px-3 py-1.5 font-medium"
                                    :class="timelineZoom === mode ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-gray-50'"
                                    x-text="({day: @js(__('projects.zoom_day')), week: @js(__('projects.zoom_week')), month: @js(__('projects.zoom_month'))})[mode]"></button>
                        </template>
                    </div>
                    <div class="inline-flex rounded-lg border border-gray-200 p-0.5" role="group" aria-label="{{ __('projects.card_dates') }}">
                        <button type="button" @click="setTimelineColorBy('list')"
                                class="rounded-md px-3 py-1.5 font-medium"
                                :class="timelineColorBy === 'list' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-gray-50'"
                                x-text="config.i18n.colorByList"></button>
                        <button type="button" @click="setTimelineColorBy('label')"
                                class="rounded-md px-3 py-1.5 font-medium"
                                :class="timelineColorBy === 'label' ? 'bg-brand-50 text-brand-700' : 'text-ink hover:bg-gray-50'"
                                x-text="config.i18n.colorByLabel"></button>
                    </div>
                    <button type="button" @click="goToToday()" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                        {{ __('projects.go_to_today') }}
                    </button>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-ink">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rotate-45 rounded-[2px]" style="background: {{ config('calendar.colors.milestone', '#7c3aed') }};"></span>{{ __('projects.milestone') }}</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 bg-brand-500"></span>{{ __('projects.today') }}</span>
                </div>
            </div>

            <div x-ref="frappeTimeline"
                 class="mt-4 h-[70vh] min-h-[420px] rounded-xl border border-gray-200 bg-white"
                 style="--gantt-name-width:12rem;--gantt-row-height:44px;--gantt-head-height:56px;"></div>
            @if($canManageContent)
                @php
                    $undatedCards = $activeLists->flatMap(fn ($list) => $list->cards->where('is_archived', false)->filter(fn ($card) => ! $card->start_at && ! $card->due_at)->map(fn ($card) => ['id' => $card->id, 'title' => $card->title, 'list' => $list->name]));
                @endphp
                @if($undatedCards->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3">
                        <p class="text-xs font-semibold text-amber-900">{{ __('projects.no_date_cards') }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($undatedCards as $undated)
                                <button type="button" @click="openCard({{ $undated['id'] }})" class="inline-flex items-center gap-1.5 rounded-md border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-100" title="{{ $undated['list'] }}">
                                    <span class="max-w-[12rem] truncate">{{ $undated['title'] }}</span>
                                    <span class="text-brand-600">{{ __('projects.set_first_date') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
        @endif

        {{-- Card detail modal --}}
        <div x-show="cardModal.open" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div
                class="fixed inset-0 bg-gray-900/40"
                @click="closeCard()"
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
            ></div>
            <div
                class="relative mx-auto my-8 w-full max-w-6xl rounded-2xl bg-white shadow-xl border border-gray-200"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-3 scale-[0.98]"
            >
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-6 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ __('projects.card') }}</p>
                        @if($canManageContent)
                            <input x-model="cardModal.card.title" @blur="saveCardField('title')" maxlength="255"
                                   @keydown.enter.prevent="saveCardField('title')"
                                   @keydown.escape.prevent="closeCard()"
                                   class="mt-1 w-full rounded-md border-transparent bg-transparent px-0 py-1 text-xl font-semibold text-gray-900 hover:border-gray-300 focus:border-brand-500 focus:ring-brand-500">
                        @else
                            <h3 class="mt-1 text-xl font-semibold text-gray-900" x-text="cardModal.card.title"></h3>
                        @endif
                    </div>
                    <button type="button" @click="closeCard()" class="rounded-lg p-1.5 text-muted hover:bg-gray-100 hover:text-gray-900">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-0 lg:grid-cols-3">
                    <div class="lg:col-span-2 p-6 space-y-6 max-h-[75vh] overflow-y-auto">
                        <div class="flex flex-wrap gap-2" x-show="cardModal.card.labels && cardModal.card.labels.length">
                            <template x-for="label in cardModal.card.labels" :key="'ml-'+label.id">
                                <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold" :style="`background:${label.bg};color:${label.text}`" x-text="label.name || ' '"></span>
                            </template>
                        </div>

                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="h-4 w-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
                                <h4 class="text-sm font-semibold text-gray-900">{{ __('projects.description') }}</h4>
                            </div>
                            @if($canManageContent)
                                <textarea x-model="cardModal.card.description" @blur="saveCardField('description')" rows="4" maxlength="5000"
                                          @keydown.enter.prevent="saveCardField('description')"
                                          @keydown.escape.prevent="closeCard()"
                                          placeholder="{{ __('projects.description_placeholder') }}"
                                          class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                                <p class="mt-1 text-xs text-muted">{{ __('projects.description_hint') }}</p>
                            @else
                                <p class="text-sm text-ink whitespace-pre-line" x-text="cardModal.card.description || @js(__('projects.no_description'))"></p>
                            @endif
                        </div>

                        {{-- Checklists --}}
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-3">
                                <h4 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                    <svg class="h-4 w-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    {{ __('projects.checklists') }}
                                </h4>
                            </div>
                            <div class="space-y-4">
                                <template x-for="cl in (cardModal.card.checklists || [])" :key="'cl-'+cl.id">
                                    <div class="rounded-lg border border-gray-200 p-3">
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <p class="text-sm font-semibold text-gray-900" x-text="cl.title"></p>
                                            @if($canManageContent)
                                                <button type="button" class="text-xs text-red-600 hover:text-red-700" @click="deleteChecklist(cl.id)">{{ __('Delete') }}</button>
                                            @endif
                                        </div>
                                        <div class="mb-2">
                                            <div class="flex items-center justify-between text-[11px] text-muted mb-1">
                                                <span x-text="checklistProgressText(cl)"></span>
                                                <span x-text="checklistPercent(cl) + '%' "></span>
                                            </div>
                                            <div class="h-1.5 w-full rounded-full bg-gray-200 overflow-hidden"><div class="h-1.5 rounded-full bg-brand-500" :style="`width:${checklistPercent(cl)}%`"></div></div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <template x-for="item in (cl.items || [])" :key="'cli-'+item.id">
                                                <div class="flex items-center gap-2 group">
                                                    <input type="checkbox" :checked="item.is_done" @change="toggleChecklistItem(item, $event.target.checked)" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" {{ $canManageContent ? '' : 'disabled' }}>
                                                    <input type="text" :value="item.content" @blur="renameChecklistItem(item, $event.target.value)" class="flex-1 rounded border-transparent bg-transparent px-1 py-0.5 text-sm focus:border-brand-500 focus:bg-white focus:ring-brand-500" :class="item.is_done ? 'line-through text-muted' : 'text-gray-800'" {{ $canManageContent ? '' : 'readonly' }}>
                                                    @if($canManageContent)
                                                        <button type="button" class="opacity-0 group-hover:opacity-100 text-muted hover:text-red-600" @click="deleteChecklistItem(item.id)" title="{{ __('Delete') }}">
                                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    @endif
                                                </div>
                                            </template>
                                        </div>
                                        @if($canManageContent)
                                            <div class="mt-2 flex gap-2">
                                                <input type="text" x-model="newItem[cl.id]" @keydown.enter.prevent="addChecklistItem(cl.id)" placeholder="{{ __('projects.add_item') }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                                <button type="button" @click="addChecklistItem(cl.id)" class="shrink-0 rounded-md bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200">{{ __('Add') }}</button>
                                            </div>
                                        @endif
                                    </div>
                                </template>
                            </div>
                            @if($canManageContent)
                                <div class="mt-3 flex gap-2">
                                    <input type="text" x-model="newChecklistTitle" @keydown.enter.prevent="addChecklist()" placeholder="{{ __('projects.new_checklist') }}" class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <button type="button" @click="addChecklist()" class="shrink-0 rounded-md bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200">{{ __('projects.add_checklist') }}</button>
                                </div>
                            @endif
                        </div>

                        {{-- Attachments --}}
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-3 flex items-center gap-2">
                                <svg class="h-4 w-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/></svg>
                                {{ __('projects.attachments') }}
                            </h4>
                            <div class="space-y-2">
                                <template x-for="att in (cardModal.card.attachments || [])" :key="'att-'+att.id">
                                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 p-2">
                                        <template x-if="att.is_image">
                                            <a :href="att.url" target="_blank" class="shrink-0"><img :src="att.url" :alt="att.original_name" class="h-12 w-12 rounded object-cover border border-gray-200"></a>
                                        </template>
                                        <template x-if="!att.is_image">
                                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded bg-gray-100 text-[10px] font-bold text-gray-600 uppercase" x-text="(att.original_name.split('.').pop() || 'FILE').substring(0,4)"></div>
                                        </template>
                                        <div class="min-w-0 flex-1">
                                            <a :href="att.download_url" class="block truncate text-sm font-medium text-gray-900 hover:text-brand-600" x-text="att.original_name"></a>
                                            <p class="text-xs text-muted"><span x-text="att.size_human"></span> ? <span x-text="att.user_name"></span> ? <span x-text="att.created_at_human"></span></p>
                                        </div>
                                        <template x-if="att.can_delete">
                                            <button type="button" @click="deleteAttachment(att.id)" class="text-xs text-red-600 hover:text-red-700">{{ __('Delete') }}</button>
                                        </template>
                                    </div>
                                </template>
                                <p x-show="!(cardModal.card.attachments||[]).length" class="text-sm text-muted">{{ __('projects.no_attachments') }}</p>
                            </div>
                            @if($canManageContent)
                                <div class="mt-3">
                                    <input type="file" x-ref="attachmentInput" @change="uploadAttachment($event)" class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                                    <p class="mt-1 text-xs text-muted">{{ __('projects.attachment_hint') }}</p>
                                </div>
                            @endif
                        </div>

                        {{-- Comments --}}
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-3 flex items-center gap-2">
                                <svg class="h-4 w-4 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                                {{ __('projects.comments') }}
                            </h4>
                            @if($canManageContent)
                                <div class="mb-4">
                                    <textarea x-model="newComment" rows="3" placeholder="{{ __('projects.write_comment') }}" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                                    <div class="mt-2 flex justify-end">
                                        <x-button variant="primary" size="sm" type="button" @click="addComment()" x-bind:disabled="!newComment.trim()">{{ __('projects.comment') }}</x-button>
                                    </div>
                                </div>
                            @endif
                            <div class="space-y-3">
                                <template x-for="c in (cardModal.card.comments || [])" :key="'c-'+c.id">
                                    <div class="rounded-lg border border-gray-200 p-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="text-xs text-muted"><span class="font-semibold text-gray-800" x-text="c.user_name"></span> ? <span x-text="c.created_at_human"></span></div>
                                            <div class="flex items-center gap-2" x-show="c.can_manage">
                                                <button type="button" class="text-xs text-brand-600 hover:text-brand-700" @click="startEditComment(c)">{{ __('Edit') }}</button>
                                                <button type="button" class="text-xs text-red-600 hover:text-red-700" @click="deleteComment(c.id)">{{ __('Delete') }}</button>
                                            </div>
                                        </div>
                                        <template x-if="editingCommentId !== c.id">
                                            <p class="mt-2 text-sm text-gray-800 whitespace-pre-wrap break-words" x-text="c.body"></p>
                                        </template>
                                        <template x-if="editingCommentId === c.id">
                                            <div class="mt-2">
                                                <textarea x-model="editingCommentBody" rows="3"
                                                          @keydown.enter.prevent="saveCommentEdit(c.id)"
                                                          @keydown.escape.prevent="cancelCommentEdit()"
                                                          class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                                                <div class="mt-2 flex gap-2">
                                                    <x-button variant="primary" size="sm" type="button" @click="saveCommentEdit(c.id)">{{ __('Save') }}</x-button>
                                                    <button type="button" class="text-sm text-ink" @click="cancelCommentEdit()">{{ __('Cancel') }}</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <p x-show="!(cardModal.card.comments||[]).length" class="text-sm text-muted">{{ __('projects.no_comments') }}</p>
                            </div>
                        </div>

                        {{-- Activity --}}
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900 mb-3">{{ __('projects.activity') }}</h4>
                            <div class="space-y-2">
                                <template x-for="a in (cardModal.card.activities || [])" :key="'a-'+a.id">
                                    <div class="text-xs text-muted">
                                        <span class="font-medium text-gray-800" x-text="a.user_name"></span>
                                        <span x-text="activityText(a)"></span>
                                        ? <span x-text="a.created_at_human"></span>
                                    </div>
                                </template>
                                <p x-show="!(cardModal.card.activities||[]).length" class="text-sm text-muted">{{ __('projects.no_activity') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t lg:border-t-0 lg:border-l border-gray-200 bg-gray-50/60 p-6 space-y-5 rounded-b-2xl lg:rounded-bl-none lg:rounded-r-2xl">
                        @if($canManageContent)
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">{{ __('projects.members') }}</p>
                                <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                    <template x-for="member in boardMembers" :key="member.id">
                                        <label class="flex items-center gap-2 text-sm text-gray-700">
                                            <input type="checkbox" :value="member.id" :checked="cardModal.card.member_ids?.includes(member.id)"
                                                   @change="toggleCardMember(member.id, $event.target.checked)" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                            <span x-text="member.name"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">{{ __('projects.labels') }}</p>
                                <div class="space-y-1.5 max-h-44 overflow-y-auto">
                                    <template x-for="label in boardLabels" :key="label.id">
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" :value="label.id" :checked="cardModal.card.label_ids?.includes(label.id)"
                                                   @change="toggleCardLabel(label.id, $event.target.checked)" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                            <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold min-w-[3rem]" :style="`background:${label.bg};color:${label.text}`" x-text="label.name || @js(__('projects.color_only'))"></span>
                                        </label>
                                    </template>
                                    <p x-show="boardLabels.length === 0" class="text-xs text-muted">{{ __('projects.no_labels_yet') }}</p>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">{{ __('projects.card_dates') }}</p>
                                <div class="grid grid-cols-1 gap-2">
                                    <div>
                                        <label class="block text-xs text-muted mb-1">{{ __('projects.start_date') }}</label>
                                        <input type="datetime-local" x-model="cardModal.card.start_at" @change="saveCardDates()"
                                               class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-muted mb-1">{{ __('projects.due_date') }}</label>
                                        <input type="datetime-local" x-model="cardModal.card.due_at" @change="saveCardDates()"
                                               class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    </div>
                                </div>
                                <p class="mt-2 text-xs text-muted">
                                    {{ __('projects.duration') }}:
                                    <span class="font-medium text-gray-800" x-text="cardDurationText(cardModal.card)"></span>
                                </p>
                                <p x-show="cardModal.card.range_warning" class="mt-1 text-xs font-medium text-amber-700" x-text="cardModal.card.range_warning"></p>
                                <button type="button" @click="clearCardDates()" x-show="cardModal.card.start_at || cardModal.card.due_at"
                                        class="mt-2 text-xs font-medium text-brand-600 hover:text-brand-700">{{ __('projects.clear_dates') }}</button>
                                <label class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" x-model="cardModal.card.is_done" @change="saveCardField('is_done')" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                    <span>{{ __('projects.mark_done') }}</span>
                                </label>
                            </div>

                            <div class="pt-2 border-t border-gray-200">
                                <form :action="cardArchiveUrl(cardModal.card.id)" method="POST" onsubmit="return confirm(@js(__('projects.confirm_archive_card')))">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                        {{ __('projects.archive_card') }}
                                    </button>
                                </form>
                            </div>
                        @else
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">{{ __('projects.card_dates') }}</p>
                                <p class="text-sm text-gray-900">
                                    <span x-text="cardModal.card.start_at_display || '—'"></span>
                                    &ndash;
                                    <span x-text="cardModal.card.due_at_display || '—'"></span>
                                </p>
                                <p class="mt-1 text-xs text-muted" x-text="cardDurationText(cardModal.card)"></p>
                                <p x-show="cardModal.card.range_warning" class="mt-1 text-xs font-medium text-amber-700" x-text="cardModal.card.range_warning"></p>
                                <p x-show="cardModal.card.is_done" class="mt-1 text-xs font-medium text-green-700">{{ __('projects.done') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Board activity panel --}}
        <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
            <details>
                <summary class="cursor-pointer text-sm font-semibold text-gray-900">{{ __('projects.activity') }}</summary>
                <div class="mt-3 space-y-2 max-h-64 overflow-y-auto">
                    @forelse($activities as $a)
                        <div class="text-xs text-muted">
                            <span class="font-medium text-gray-800">{{ $a->user?->name ?? '' }}</span>
                            <span>{{ __('projects.'.$a->action, [], null) !== 'projects.'.$a->action ? __('projects.'.$a->action) : $a->action }}</span>
                            @if(!empty($a->meta['title'])) ? <span class="text-gray-700">{{ $a->meta['title'] }}</span>@endif
                            @if(!empty($a->meta['from']) && !empty($a->meta['to'])) <span class="text-gray-600">({{ $a->meta['from'] }} ? {{ $a->meta['to'] }})</span>@endif
                            ? <span>{{ $a->created_at?->locale(app()->getLocale())->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('projects.no_activity') }}</p>
                    @endforelse
                </div>
            </details>
        </div>

        {{-- Archived items modal --}}
        <x-modal name="archived-items" maxWidth="2xl">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">{{ __('projects.archived_items') }}</h2>
                <div class="mt-5 space-y-5">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ __('projects.archived_lists') }}</h3>
                        <div class="space-y-2">
                            @forelse($archivedLists as $alist)
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2">
                                    <span class="text-sm text-gray-900">{{ $alist->name }}</span>
                                    @if($canManageContent)
                                        <form method="POST" action="{{ route('projects.lists.restore', $alist) }}">@csrf<button type="submit" class="text-sm font-medium text-brand-600 hover:text-brand-700">{{ __('projects.restore') }}</button></form>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-muted">{{ __('projects.no_archived_lists') }}</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-2">{{ __('projects.archived_cards') }}</h3>
                        <div class="space-y-2 max-h-72 overflow-y-auto">
                            @forelse($archivedCards as $acard)
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2">
                                    <div>
                                        <p class="text-sm text-gray-900">{{ $acard['title'] }}</p>
                                        <p class="text-xs text-muted">{{ $acard['list_name'] }}</p>
                                    </div>
                                    @if($canManageContent)
                                        <form method="POST" action="{{ route('projects.cards.restore', $acard['id']) }}">@csrf<button type="submit" class="text-sm font-medium text-brand-600 hover:text-brand-700">{{ __('projects.restore') }}</button></form>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-muted">{{ __('projects.no_archived_cards') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end">
                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">{{ __('Close') }}</x-button>
                </div>
            </div>
        </x-modal>
        @if($canManageMembers)
        <x-modal name="manage-members" maxWidth="2xl">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">{{ __('projects.manage_members') }}</h2>
                <p class="mt-1 text-sm text-ink">{{ __('projects.manage_members_subtitle') }}</p>

                <div class="mt-5 space-y-3">
                    @foreach($board->members as $member)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $member->name }}</p>
                                <p class="text-xs text-muted">{{ $member->pivot->role === 'owner' ? __('projects.owner') : __('projects.member') }}</p>
                            </div>
                            @if($member->id !== $board->owner_id)
                                <form method="POST" action="{{ route('projects.boards.members.destroy', [$board, $member]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">{{ __('projects.remove') }}</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('projects.boards.members.store', $board) }}" class="mt-5 border-t border-gray-200 pt-4 flex flex-col sm:flex-row gap-3">
                    @csrf
                    <div class="flex-1">
                        <x-input-label for="add_member_user_id" :value="__('projects.add_member')" />
                        <select id="add_member_user_id" name="user_id" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="">{{ __('projects.select_user') }}</option>
                            @foreach($users->whereNotIn('id', $board->members->pluck('id')) as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:self-end">
                        <x-button variant="primary" type="submit">{{ __('projects.add') }}</x-button>
                    </div>
                </form>

                <div class="mt-6 flex justify-end">
                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">{{ __('Close') }}</x-button>
                </div>
            </div>
        </x-modal>
        @endif

        @if($canManageBoard)
        <x-modal name="board-settings" maxWidth="2xl">
            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900">{{ __('projects.board_settings') }}</h2>
                <form method="POST" action="{{ route('projects.boards.update', $board) }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <x-input-label for="settings_name" :value="__('projects.board_name')" />
                        <x-text-input id="settings_name" name="name" type="text" class="mt-1.5 block w-full" :value="$board->name" required maxlength="120" />
                    </div>
                    <div>
                        <x-input-label for="settings_description" :value="__('projects.description')" />
                        <textarea id="settings_description" name="description" rows="3" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ $board->description }}</textarea>
                    </div>
                    <div>
                        <x-input-label :value="__('projects.board_color')" />
                        <x-color-picker name="color" :colors="$boardColors" :selected="$board->color"
                                        :label="__('projects.board_color')" class="mt-2" />
                        <x-input-error :messages="$errors->get('color')" class="mt-2" />
                    </div>
                    <div class="flex justify-end">
                        <x-button variant="primary" type="submit">{{ __('Save') }}</x-button>
                    </div>
                </form>

                <div class="mt-6 border-t border-gray-200 pt-5">
                    <h3 class="text-sm font-semibold text-gray-900">{{ __('projects.project_timeline') }}</h3>
                    <form method="POST" action="{{ route('projects.boards.timeline', $board) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <x-input-label for="settings_start_date" :value="__('projects.start_date')" />
                            <x-text-input id="settings_start_date" name="start_date" type="date" class="mt-1.5 block w-full" :value="old('start_date', $board->start_date?->format('Y-m-d'))" />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="settings_end_date" :value="__('projects.end_date')" />
                            <x-text-input id="settings_end_date" name="end_date" type="date" class="mt-1.5 block w-full" :value="old('end_date', $board->end_date?->format('Y-m-d'))" />
                            <x-input-error :messages="$errors->get('end_date')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="settings_status" :value="__('projects.status')" />
                            <select id="settings_status" name="status" class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                @foreach($boardStatuses as $key => $statusOption)
                                    <option value="{{ $key }}" @selected(old('status', $board->status) === $key)>{{ __($statusOption['label_key'] ?? 'projects.status.'.$key) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <x-button variant="secondary" size="sm" type="submit">{{ __('Save') }}</x-button>
                        </div>
                    </form>

                    <h4 class="mt-5 text-sm font-semibold text-gray-900">{{ __('projects.milestones') }}</h4>
                    <div class="mt-2 space-y-2">
                        @forelse($board->milestones as $milestone)
                            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 px-3 py-2">
                                <form method="POST" action="{{ route('projects.milestones.update', $milestone) }}" class="flex flex-1 flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input name="title" value="{{ $milestone->title }}" maxlength="160" class="min-w-[10rem] flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <input type="date" name="due_date" value="{{ $milestone->due_date->format('Y-m-d') }}" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <label class="flex items-center gap-1 text-xs text-gray-700">
                                        <input type="checkbox" name="is_done" value="1" @checked($milestone->is_done) class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                        {{ __('projects.done') }}
                                    </label>
                                    <x-button variant="secondary" size="sm" type="submit">{{ __('Save') }}</x-button>
                                </form>
                                <form method="POST" action="{{ route('projects.milestones.destroy', $milestone) }}" onsubmit="return confirm(@js(__('projects.confirm_delete_milestone', ['title' => $milestone->title])))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-700">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-muted">{{ __('projects.no_milestones') }}</p>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('projects.boards.milestones.store', $board) }}" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-[1fr,auto,auto]">
                        @csrf
                        <input name="title" maxlength="160" placeholder="{{ __('projects.milestone_title_placeholder') }}" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" required>
                        <input type="date" name="due_date" class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" required>
                        <x-button variant="secondary" size="sm" type="submit">{{ __('projects.add_milestone') }}</x-button>
                    </form>
                </div>

                <div class="mt-6 border-t border-gray-200 pt-5">
                    <h3 class="text-sm font-semibold text-gray-900">{{ __('projects.labels') }}</h3>
                    <div class="mt-3 space-y-2">
                        @foreach($board->labels as $label)
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('projects.labels.update', $label) }}" class="flex flex-1 items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input name="name" value="{{ $label->name }}" maxlength="50" placeholder="{{ __('projects.label_name') }}"
                                           class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <x-color-picker name="color" :colors="$labelColors" :selected="$label->color"
                                                    :label="__('projects.label_color')" class="max-w-[16rem]" />
                                    <x-button variant="secondary" size="sm" type="submit">{{ __('Save') }}</x-button>
                                </form>
                                <form method="POST" action="{{ route('projects.labels.destroy', $label) }}" onsubmit="return confirm(@js(__('projects.confirm_delete_label')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:text-red-700">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('projects.boards.labels.store', $board) }}" class="mt-4 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input name="name" maxlength="50" placeholder="{{ __('projects.new_label_name') }}" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-color-picker name="color" :colors="$labelColors"
                                        :label="__('projects.label_color')" class="max-w-[16rem]" />
                        <x-button variant="secondary" type="submit">{{ __('projects.add_label') }}</x-button>
                    </form>
                </div>

                <div class="mt-6 border-t border-gray-200 pt-5 flex items-center justify-between gap-3">
                    <form method="POST" action="{{ route('projects.boards.archive', $board) }}" onsubmit="return confirm(@js(__('projects.confirm_archive_board')))">
                        @csrf
                        <input type="hidden" name="archived" value="1">
                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">{{ __('projects.archive_board') }}</button>
                    </form>
                    <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">{{ __('Close') }}</x-button>
                </div>
            </div>
        </x-modal>
        @endif
    </div>
</x-app-layout>
