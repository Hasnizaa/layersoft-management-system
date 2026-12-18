<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('User Management') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('User List')"
        :subtitle="__('Manage staff accounts, administrator roles, and active status.')"
    >
        <x-slot name="actions">
            <x-button variant="primary" :href="route('admin.users.create')">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('Add User') }}</span>
            </x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-4">
        <x-card :padding="false" class="p-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="relative flex-1 max-w-md">
                    <x-text-input
                        type="text"
                        name="search"
                        :value="$search"
                        :placeholder="__('Search name, email, employee no., department...')"
                        class="w-full"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <x-button variant="primary" type="submit" size="md">
                        {{ __('Search') }}
                    </x-button>
                    @if ($search !== '')
                        <x-button variant="secondary" :href="route('admin.users.index')" size="md">
                            {{ __('Reset') }}
                        </x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5">{{ __('Name & Email') }}</th>
                    <th class="px-4 py-3.5">{{ __('Employee No.') }}</th>
                    <th class="px-4 py-3.5">{{ __('Department') }}</th>
                    <th class="px-4 py-3.5">{{ __('Phone') }}</th>
                    <th class="px-4 py-3.5">{{ __('Role') }}</th>
                    <th class="px-4 py-3.5">{{ __('Status') }}</th>
                    <th class="px-4 py-3.5 text-right">{{ __('Actions') }}</th>
                </tr>
            </x-slot>

            @forelse ($users as $user)
                <tr class="hover:bg-gray-50/80 transition-colors">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                        <div class="text-xs text-ink">{{ $user->email }}</div>
                    </td>
                    <td class="px-4 py-3.5 text-ink">{{ $user->employee_no ?? '-' }}</td>
                    <td class="px-4 py-3.5 text-ink">{{ $user->department ?? '-' }}</td>
                    <td class="px-4 py-3.5 text-ink">{{ $user->phone ?? '-' }}</td>
                    <td class="px-4 py-3.5">
                        @if ($user->is_admin)
                            <x-badge status="brand">{{ __('role.admin') }}</x-badge>
                        @else
                            <x-badge status="neutral">{{ __('role.staff') }}</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if ($user->is_active)
                            <x-badge status="active">{{ __('Active') }}</x-badge>
                        @else
                            <x-badge status="inactive">{{ __('Inactive') }}</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-2">
                            <x-button variant="secondary" size="xs" :href="route('admin.users.edit', $user)">
                                {{ __('Edit') }}
                            </x-button>

                            @if (Auth::id() !== $user->id)
                                <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button
                                        :variant="$user->is_active ? 'danger-soft' : 'success-soft'"
                                        size="xs"
                                        type="submit"
                                    >
                                        {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                    </x-button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-4">
                        <x-empty-state compact icon="inbox" :title="__('No users found.')" />
                    </td>
                </tr>
            @endforelse

            @if ($users->hasPages())
                <x-slot name="footer">
                    {{ $users->links() }}
                </x-slot>
            @endif
        </x-table>
    </div>
</x-app-layout>
