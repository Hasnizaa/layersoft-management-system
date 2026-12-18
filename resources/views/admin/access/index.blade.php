<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('nav.module_access') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('Module Access Matrix')"
        :subtitle="__('Select the modules each staff member can access. Administrators always have access to all modules.')"
    />

    <form method="POST" action="{{ route('admin.access.update') }}">
        @csrf

        <x-table>
            <x-slot name="head">
                <tr>
                    <th class="px-4 py-3.5 text-left">{{ __('User') }}</th>
                    @foreach ($modules as $moduleKey => $moduleLabel)
                        <th class="px-4 py-3.5 text-center">{{ __($moduleLabel) }}</th>
                    @endforeach
                </tr>
            </x-slot>

            @forelse ($users as $user)
                @php
                    $userModuleMap = $user->modulePermissions
                        ->pluck('can_view', 'module')
                        ->all();
                @endphp
                <tr class="hover:bg-gray-50/80 transition-colors">
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-900">{{ $user->name }}</span>
                            @if (! $user->is_active)
                                <x-badge status="inactive">{{ __('Inactive') }}</x-badge>
                            @endif
                        </div>
                        <div class="text-xs text-ink">{{ $user->email }}</div>
                    </td>

                    @foreach ($modules as $moduleKey => $moduleLabel)
                        <td class="px-4 py-3.5 text-center">
                            <input
                                type="checkbox"
                                name="permissions[{{ $user->id }}][{{ $moduleKey }}]"
                                value="1"
                                aria-label="{{ $user->name }} - {{ __($moduleLabel) }}"
                                @checked((bool) ($userModuleMap[$moduleKey] ?? false))
                                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 cursor-pointer"
                            />
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($modules) + 1 }}" class="px-4 py-4">
                        <x-empty-state compact icon="inbox" :title="__('No non-admin users found.')" />
                    </td>
                </tr>
            @endforelse

            @if ($users->isNotEmpty())
                <x-slot name="footer">
                    <div class="flex items-center justify-end">
                        <x-button variant="primary" type="submit">
                            {{ __('Save') }}
                        </x-button>
                    </div>
                </x-slot>
            @endif
        </x-table>
    </form>
</x-app-layout>
