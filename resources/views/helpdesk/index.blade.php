<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('helpdesk.title') }}</h1>
    </x-slot>

    <x-page-header :title="__('helpdesk.title')" :subtitle="__('helpdesk.subtitle')">
        @if (auth()->user()->is_admin)
            <x-slot name="actions">
                <x-button variant="secondary" :href="route('admin.helpdesk.settings')">{{ __('helpdesk.settings') }}</x-button>
            </x-slot>
        @endif
    </x-page-header>

    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card
                :label="__('helpdesk.open_tickets')"
                :value="($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['waiting_client'] ?? 0)"
                icon="chat-bubble"
                tone="info"
            />
            <x-stat-card :label="__('helpdesk.unassigned')" :value="$counts['unassigned'] ?? 0" icon="users" tone="warning" />
            <x-stat-card :label="__('helpdesk.overdue')" :value="$counts['overdue'] ?? 0" icon="clock" tone="danger" />
            <x-stat-card :label="__('helpdesk.resolved_this_week')" :value="$counts['resolved'] ?? 0" icon="clipboard-check" tone="success" />
        </div>

        <x-card>
            @php $tab = $filters['tab'] ?? ''; @endphp
            <x-tabs :tabs="array_filter([
                ['label' => __('helpdesk.all').' ('.($counts['all'] ?? 0).')', 'href' => route('modules.helpdesk'), 'active' => $tab === '' && empty($filters['status'])],
                ['label' => __('helpdesk.mine').' ('.($counts['mine'] ?? 0).')', 'href' => route('modules.helpdesk', ['tab' => 'mine']), 'active' => $tab === 'mine'],
                auth()->user()->is_admin ? ['label' => __('helpdesk.unassigned').' ('.($counts['unassigned'] ?? 0).')', 'href' => route('modules.helpdesk', ['tab' => 'unassigned']), 'active' => $tab === 'unassigned'] : null,
                auth()->user()->is_admin ? ['label' => __('helpdesk.overdue').' ('.($counts['overdue'] ?? 0).')', 'href' => route('modules.helpdesk', ['tab' => 'overdue']), 'active' => $tab === 'overdue'] : null,
            ])" />

            <form method="GET" class="mt-4 grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-6">
                <input type="hidden" name="tab" value="{{ $filters['tab'] ?? '' }}">
                <div class="sm:col-span-2">
                    <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('helpdesk.search_placeholder') }}" class="block w-full rounded-control border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500" />
                </div>
                <x-select name="status" :options="collect($statuses)->mapWithKeys(fn ($cfg, $key) => [$key => __($cfg['label'])])->all()" :selected="$filters['status'] ?? ''" :placeholder="__('helpdesk.all_statuses')" />
                <x-select name="priority" :options="collect($priorities)->mapWithKeys(fn ($cfg, $key) => [$key => __($cfg['label'])])->all()" :selected="$filters['priority'] ?? ''" :placeholder="__('helpdesk.all_priorities')" />
                <x-select name="category_id" :options="$categories" :selected="$filters['category_id'] ?? ''" :placeholder="__('helpdesk.all_categories')" />
                <div class="flex items-center gap-2">
                    <x-button variant="primary" type="submit" class="w-full justify-center">{{ __('helpdesk.filter') }}</x-button>
                    <x-button variant="secondary" :href="route('modules.helpdesk')">{{ __('helpdesk.reset') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3">{{ __('helpdesk.ticket') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.requester') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.category') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.priority_label') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.status_label') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.assigned_to') }}</th>
                    <th class="px-4 py-3">{{ __('helpdesk.last_activity') }}</th>
                </tr>
            </x-slot>

            @forelse ($tickets as $ticket)
                <tr class="transition-ui hover:bg-gray-50/80">
                    <td class="px-4 py-3" data-label="{{ __('helpdesk.ticket') }}">
                        <a href="{{ route('helpdesk.tickets.show', $ticket) }}" class="font-medium text-brand-700 hover:text-brand-800">{{ $ticket->number }}</a>
                        <div class="text-gray-700">{{ $ticket->subject }}</div>
                        @if ($ticket->isOverdue())
                            <span class="mt-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-700">{{ __('helpdesk.overdue') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3" data-label="{{ __('helpdesk.requester') }}">
                        <div class="text-gray-900">{{ $ticket->requester_name }}</div>
                        <div class="text-xs text-muted">{{ $ticket->requester_company ?: $ticket->requester_email }}</div>
                    </td>
                    <td class="px-4 py-3 text-gray-700" data-label="{{ __('helpdesk.category') }}">{{ $ticket->category?->nameForLocale() ?? '-' }}</td>
                    <td class="px-4 py-3" data-label="{{ __('helpdesk.priority_label') }}">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium text-white" style="background-color: {{ $ticket->priorityColor() }}">{{ __('helpdesk.priority.'.$ticket->priority) }}</span>
                    </td>
                    <td class="px-4 py-3" data-label="{{ __('helpdesk.status_label') }}">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium text-white" style="background-color: {{ $ticket->statusColor() }}">{{ __('helpdesk.status.'.$ticket->status) }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-700" data-label="{{ __('helpdesk.assigned_to') }}">{{ $ticket->assignee?->name ?? __('helpdesk.unassigned') }}</td>
                    <td class="px-4 py-3 text-gray-600" data-label="{{ __('helpdesk.last_activity') }}">{{ ($ticket->last_activity_at ?? $ticket->updated_at)?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-4">
                        <x-empty-state compact icon="chat" :title="__('helpdesk.no_tickets')" />
                    </td>
                </tr>
            @endforelse

            @if ($tickets->hasPages())
                <x-slot name="footer">
                    {{ $tickets->links() }}
                </x-slot>
            @endif
        </x-table>
    </div>
</x-app-layout>
