<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('helpdesk.title') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-muted">{{ __('helpdesk.subtitle') }}</p>
                </div>
                @if(auth()->user()->is_admin)
                    <a href="{{ route('admin.helpdesk.settings') }}" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('helpdesk.settings') }}</a>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-muted">{{ __('helpdesk.open_tickets') }}</p><p class="mt-1 text-2xl font-semibold text-gray-900">{{ ($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['waiting_client'] ?? 0) }}</p></div>
                <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-muted">{{ __('helpdesk.unassigned') }}</p><p class="mt-1 text-2xl font-semibold text-gray-900">{{ $counts['unassigned'] ?? 0 }}</p></div>
                <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-muted">{{ __('helpdesk.overdue') }}</p><p class="mt-1 text-2xl font-semibold text-red-600">{{ $counts['overdue'] ?? 0 }}</p></div>
                <div class="rounded-xl border border-gray-200 bg-white p-4"><p class="text-xs text-muted">{{ __('helpdesk.resolved_this_week') }}</p><p class="mt-1 text-2xl font-semibold text-gray-900">{{ $counts['resolved'] ?? 0 }}</p></div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white">
                <div class="border-b border-gray-200 px-4 py-3">
                    <div class="flex flex-wrap gap-2 text-sm">
                        @php $tab = $filters['tab'] ?? ''; @endphp
                        <a href="{{ route('modules.helpdesk') }}" class="rounded-lg px-3 py-1.5 {{ $tab === '' && empty($filters['status']) ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">{{ __('helpdesk.all') }} ({{ $counts['all'] ?? 0 }})</a>
                        <a href="{{ route('modules.helpdesk', ['tab' => 'mine']) }}" class="rounded-lg px-3 py-1.5 {{ $tab === 'mine' ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">{{ __('helpdesk.mine') }} ({{ $counts['mine'] ?? 0 }})</a>
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('modules.helpdesk', ['tab' => 'unassigned']) }}" class="rounded-lg px-3 py-1.5 {{ $tab === 'unassigned' ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">{{ __('helpdesk.unassigned') }} ({{ $counts['unassigned'] ?? 0 }})</a>
                            <a href="{{ route('modules.helpdesk', ['tab' => 'overdue']) }}" class="rounded-lg px-3 py-1.5 {{ $tab === 'overdue' ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">{{ __('helpdesk.overdue') }} ({{ $counts['overdue'] ?? 0 }})</a>
                        @endif
                    </div>
                </div>
                <div class="p-4 border-b border-gray-100">
                    <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-6">
                        <input type="hidden" name="tab" value="{{ $filters['tab'] ?? '' }}">
                        <div class="sm:col-span-2">
                            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('helpdesk.search_placeholder') }}" class="block w-full rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400" />
                        </div>
                        <select name="status" class="rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400">
                            <option value="">{{ __('helpdesk.all_statuses') }}</option>
                            @foreach($statuses as $key => $cfg)
                                <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ __($cfg['label']) }}</option>
                            @endforeach
                        </select>
                        <select name="priority" class="rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400">
                            <option value="">{{ __('helpdesk.all_priorities') }}</option>
                            @foreach($priorities as $key => $cfg)
                                <option value="{{ $key }}" @selected(($filters['priority'] ?? '') === $key)>{{ __($cfg['label']) }}</option>
                            @endforeach
                        </select>
                        <select name="category_id" class="rounded-xl border-gray-200 text-sm focus:border-brand-400 focus:ring-brand-400">
                            <option value="">{{ __('helpdesk.all_categories') }}</option>
                            @foreach($categories as $id => $name)
                                <option value="{{ $id }}" @selected((string)($filters['category_id'] ?? '') === (string)$id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <x-primary-button class="justify-center">{{ __('helpdesk.filter') }}</x-primary-button>
                            <a href="{{ route('modules.helpdesk') }}" class="inline-flex items-center rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">{{ __('helpdesk.reset') }}</a>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">{{ __('helpdesk.ticket') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.requester') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.category') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.priority_label') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.status_label') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.assigned_to') }}</th>
                                <th class="px-4 py-3">{{ __('helpdesk.last_activity') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse($tickets as $ticket)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('helpdesk.tickets.show', $ticket) }}" class="font-medium text-brand-700 hover:text-brand-800">{{ $ticket->number }}</a>
                                        <div class="text-gray-700">{{ $ticket->subject }}</div>
                                        @if($ticket->isOverdue())
                                            <span class="mt-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-700">{{ __('helpdesk.overdue') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-gray-900">{{ $ticket->requester_name }}</div>
                                        <div class="text-xs text-muted">{{ $ticket->requester_company ?: $ticket->requester_email }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $ticket->category?->nameForLocale() ?? '-' }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium text-white" style="background-color: {{ $ticket->priorityColor() }}">{{ __('helpdesk.priority.'.$ticket->priority) }}</span></td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium text-white" style="background-color: {{ $ticket->statusColor() }}">{{ __('helpdesk.status.'.$ticket->status) }}</span></td>
                                    <td class="px-4 py-3 text-gray-700">{{ $ticket->assignee?->name ?? __('helpdesk.unassigned') }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ ($ticket->last_activity_at ?? $ticket->updated_at)?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-muted">{{ __('helpdesk.no_tickets') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-gray-100">{{ $tickets->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
