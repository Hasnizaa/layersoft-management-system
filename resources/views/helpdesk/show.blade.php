<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('modules.helpdesk') }}" class="text-sm text-muted hover:text-gray-700">&larr; {{ __('helpdesk.back') }}</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $ticket->number }}</h2>
            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium text-white" style="background-color: {{ $ticket->statusColor() }}">{{ __('helpdesk.status.'.$ticket->status) }}</span>
            @if($ticket->isOverdue())
                <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700">{{ __('helpdesk.overdue') }}</span>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('helpdesk.original_message') }}</p>
                                <h3 class="mt-1 text-lg font-semibold text-gray-900">{{ $ticket->subject }}</h3>
                                <p class="mt-1 text-sm text-muted">{{ $ticket->requester_name }} &lt;{{ $ticket->requester_email }}&gt; · {{ $ticket->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>
                        <div class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $ticket->description }}</div>
                        @if ($ticket->attachments->isNotEmpty())
                            <div class="mt-4 border-t border-gray-100 pt-3">
                                <p class="text-xs font-medium text-muted mb-2">{{ __('helpdesk.attachments') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($ticket->attachments as $att)
                                        <a class="inline-flex items-center rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100" href="{{ route('helpdesk.tickets.attachment', [$ticket, $att]) }}">{{ $att->original_name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach ($ticket->replies as $reply)
                            <div class="rounded-xl border p-4 {{ $reply->type === 'internal_note' ? 'border-amber-200 bg-amber-50' : ($reply->type === 'staff' ? 'border-brand-200 bg-brand-50/40' : 'border-gray-200 bg-white') }}">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-medium text-gray-900">{{ $reply->author_name }}</p>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $reply->type === 'internal_note' ? 'bg-amber-200 text-amber-900' : ($reply->type === 'staff' ? 'bg-brand-100 text-brand-800' : 'bg-gray-100 text-gray-700') }}">
                                            {{ $reply->type === 'internal_note' ? __('helpdesk.internal_note') : ($reply->type === 'staff' ? __('helpdesk.staff') : __('helpdesk.client')) }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-muted">{{ $reply->created_at?->format('d/m/Y H:i') }}</p>
                                </div>
                                <div class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $reply->body }}</div>
                                @if ($reply->attachments->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($reply->attachments as $att)
                                            <a class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50" href="{{ route('helpdesk.tickets.attachment', [$ticket, $att]) }}">{{ $att->original_name }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if(! $ticket->isClosed())
                    <div class="rounded-xl border border-gray-200 bg-white p-5" x-data="{ type: 'staff', body: '' }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-gray-900">{{ __('helpdesk.reply') }}</h3>
                            @if($cannedResponses->isNotEmpty())
                                <div>
                                    <select @change="if($event.target.value){ const t = $event.target.options[$event.target.selectedIndex]; body = ({{ Js::from(app()->getLocale()) }} === 'ms' ? t.dataset.ms : t.dataset.en) || ''; $event.target.value=''; }" class="rounded-lg border-gray-200 text-xs focus:border-brand-400 focus:ring-brand-400">
                                        <option value="">{{ __('helpdesk.insert_canned') }}</option>
                                        @foreach($cannedResponses as $cr)
                                            <option value="{{ $cr->id }}" data-en="{{ e($cr->body_en) }}" data-ms="{{ e($cr->body_ms) }}">{{ $cr->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('helpdesk.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <textarea name="body" x-model="body" rows="5" class="block w-full rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400" required maxlength="10000" placeholder="{{ __('helpdesk.reply_placeholder') }}">{{ old('body') }}</textarea>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.reply_type') }}</label>
                                    <select name="type" x-model="type" class="block w-full rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400">
                                        <option value="staff">{{ __('helpdesk.reply_to_client') }}</option>
                                        <option value="internal_note">{{ __('helpdesk.internal_note') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.set_status') }}</label>
                                    <select name="status" class="block w-full rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400">
                                        <option value="">{{ __('helpdesk.keep_status') }}</option>
                                        @foreach($statuses as $key => $cfg)
                                            <option value="{{ $key }}">{{ __($cfg['label']) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.attachments') }}</label>
                                    <input type="file" name="attachments[]" multiple class="block w-full text-xs text-gray-700 file:mr-2 file:rounded-lg file:border-0 file:bg-gray-100 file:px-2 file:py-1.5 file:text-xs" />
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <x-primary-button>{{ __('helpdesk.send_reply') }}</x-primary-button>
                                <p class="text-xs text-muted" x-show="type === 'staff'">{{ __('helpdesk.client_will_be_emailed') }}</p>
                                <p class="text-xs text-amber-700" x-show="type === 'internal_note'">{{ __('helpdesk.internal_note_hint') }}</p>
                            </div>
                        </form>
                    </div>
                    @else
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 flex items-center justify-between gap-3">
                            <p class="text-sm text-muted">{{ __('helpdesk.ticket_is_closed') }}</p>
                            @if(auth()->user()->is_admin)
                                <form method="POST" action="{{ route('helpdesk.tickets.reopen', $ticket) }}">@csrf <x-secondary-button type="submit">{{ __('helpdesk.reopen') }}</x-secondary-button></form>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <h3 class="text-sm font-semibold text-gray-900 mb-4">{{ __('helpdesk.ticket_details') }}</h3>
                        <form method="POST" action="{{ route('helpdesk.tickets.update', $ticket) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.status_label') }}</label>
                                <select name="status" class="block w-full rounded-xl border-gray-200 text-sm">
                                    @foreach($statuses as $key => $cfg)
                                        <option value="{{ $key }}" @selected($ticket->status === $key)>{{ __($cfg['label']) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.priority_label') }}</label>
                                <select name="priority" class="block w-full rounded-xl border-gray-200 text-sm">
                                    @foreach($priorities as $key => $cfg)
                                        <option value="{{ $key }}" @selected($ticket->priority === $key)>{{ __($cfg['label']) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.category') }}</label>
                                <select name="category_id" class="block w-full rounded-xl border-gray-200 text-sm">
                                    @foreach($categories as $id => $name)
                                        <option value="{{ $id }}" @selected($ticket->category_id == $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">{{ __('helpdesk.assigned_to') }}</label>
                                @if(auth()->user()->is_admin)
                                    <select name="assigned_to" class="block w-full rounded-xl border-gray-200 text-sm">
                                        <option value="">{{ __('helpdesk.unassigned') }}</option>
                                        @foreach($agents as $agent)
                                            <option value="{{ $agent->id }}" @selected((int)$ticket->assigned_to === (int)$agent->id)>{{ $agent->name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <div class="rounded-xl border border-gray-100 bg-gray-50 px-3 py-2 text-sm text-gray-700">{{ $ticket->assignee?->name ?? __('helpdesk.unassigned') }}</div>
                                @endif
                            </div>
                            <x-primary-button class="w-full justify-center">{{ __('helpdesk.save') }}</x-primary-button>
                        </form>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-5 text-sm">
                        <h3 class="text-sm font-semibold text-gray-900 mb-3">{{ __('helpdesk.requester') }}</h3>
                        <dl class="space-y-2">
                            <div><dt class="text-xs text-muted">{{ __('helpdesk.name') }}</dt><dd class="text-gray-900">{{ $ticket->requester_name }}</dd></div>
                            <div><dt class="text-xs text-muted">{{ __('helpdesk.email') }}</dt><dd class="text-gray-900 break-all">{{ $ticket->requester_email }}</dd></div>
                            @if($ticket->requester_company)<div><dt class="text-xs text-muted">{{ __('helpdesk.company') }}</dt><dd class="text-gray-900">{{ $ticket->requester_company }}</dd></div>@endif
                            @if($ticket->requester_phone)<div><dt class="text-xs text-muted">{{ __('helpdesk.phone') }}</dt><dd class="text-gray-900">{{ $ticket->requester_phone }}</dd></div>@endif
                            <div><dt class="text-xs text-muted">{{ __('helpdesk.first_response') }}</dt><dd class="text-gray-900">{{ $ticket->first_response_at?->format('d/m/Y H:i') ?? __('helpdesk.not_yet') }}</dd></div>
                            <div><dt class="text-xs text-muted">{{ __('helpdesk.created_at') }}</dt><dd class="text-gray-900">{{ $ticket->created_at?->format('d/m/Y H:i') }}</dd></div>
                        </dl>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <h3 class="text-sm font-semibold text-gray-900 mb-3">{{ __('helpdesk.timeline') }}</h3>
                        <div class="space-y-3">
                            @forelse($ticket->activities->take(20) as $activity)
                                <div class="text-xs">
                                    <p class="text-gray-700"><span class="font-medium">{{ $activity->user?->name ?? __('helpdesk.system') }}</span> · {{ __('helpdesk.activity.'.$activity->action) }}</p>
                                    <p class="text-muted">{{ $activity->created_at?->format('d/m/Y H:i') }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-muted">{{ __('helpdesk.no_activity') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
