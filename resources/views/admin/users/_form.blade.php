@php
    $isEdit = isset($user);
    $isSelf = $isEdit && Auth::id() === $user->id;
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <x-input name="name" :label="__('Name')" :value="$user->name ?? ''" required autofocus />
    <x-input name="email" type="email" :label="__('Email')" :value="$user->email ?? ''" required />
    <x-input name="employee_no" :label="__('Employee No.')" :value="$user->employee_no ?? ''" />
    <x-input name="department" :label="__('Department')" :value="$user->department ?? ''" />
    <x-input name="phone" :label="__('Phone')" :value="$user->phone ?? ''" />

    <!-- Peranan Admin -->
    <div class="flex items-start pt-1">
        <div>
            @if ($isSelf)
                <input type="hidden" name="is_admin" value="1" />
                <label class="inline-flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" checked disabled class="rounded border-gray-300 text-brand-500 shadow-sm opacity-60" />
                    <span>{{ __('role.admin') }}</span>
                </label>
                <p class="mt-1 text-xs text-muted">{{ __('users.cannot_remove_own_admin') }}</p>
            @else
                <label for="is_admin" class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input
                        id="is_admin"
                        name="is_admin"
                        type="checkbox"
                        value="1"
                        @checked(old('is_admin', $user->is_admin ?? false))
                        class="rounded border-gray-300 text-brand-500 shadow-sm focus:ring-brand-500"
                    />
                    <span>{{ __('role.admin') }}</span>
                </label>
            @endif
            <x-input-error :messages="$errors->get('is_admin')" class="mt-2" />
        </div>
    </div>

    <x-input
        name="password"
        type="password"
        :label="$isEdit ? __('users.new_password_optional') : __('Password')"
        :required="! $isEdit"
        autocomplete="new-password"
        :help="$isEdit ? __('users.leave_password_blank') : null"
    />

    <x-input
        name="password_confirmation"
        type="password"
        :label="__('Confirm Password')"
        :required="! $isEdit"
        autocomplete="new-password"
    />
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-200 pt-5">
    <x-button variant="secondary" :href="route('admin.users.index')">
        {{ __('Cancel') }}
    </x-button>
    <x-button variant="primary" type="submit">
        {{ $isEdit ? __('users.update') : __('Save') }}
    </x-button>
</div>
