@php
    $isEdit = isset($user);
    $isSelf = $isEdit && Auth::id() === $user->id;
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <!-- Nama -->
    <div>
        <x-input-label for="name" value="Nama" />
        <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user->name ?? '')" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <!-- E-mel -->
    <div>
        <x-input-label for="email" value="E-mel" />
        <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user->email ?? '')" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <!-- No. Pekerja -->
    <div>
        <x-input-label for="employee_no" value="No. Pekerja" />
        <x-text-input id="employee_no" name="employee_no" type="text" class="mt-1.5 block w-full" :value="old('employee_no', $user->employee_no ?? '')" />
        <x-input-error :messages="$errors->get('employee_no')" class="mt-2" />
    </div>

    <!-- Jabatan -->
    <div>
        <x-input-label for="department" value="Jabatan" />
        <x-text-input id="department" name="department" type="text" class="mt-1.5 block w-full" :value="old('department', $user->department ?? '')" />
        <x-input-error :messages="$errors->get('department')" class="mt-2" />
    </div>

    <!-- Telefon -->
    <div>
        <x-input-label for="phone" value="Telefon" />
        <x-text-input id="phone" name="phone" type="text" class="mt-1.5 block w-full" :value="old('phone', $user->phone ?? '')" />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <!-- Peranan Admin -->
    <div class="flex items-start pt-6">
        <div>
            @if ($isSelf)
                <input type="hidden" name="is_admin" value="1" />
                <label class="inline-flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" checked disabled class="rounded border-gray-300 text-brand-500 shadow-sm opacity-60" />
                    <span>Pentadbir (Admin)</span>
                </label>
                <p class="mt-1 text-xs text-muted">Anda tidak boleh membuang status admin diri sendiri.</p>
            @else
                <label for="is_admin" class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input
                        id="is_admin"
                        name="is_admin"
                        type="checkbox"
                        value="1"
                        @checked(old('is_admin', $user->is_admin ?? false))
                        class="rounded border-gray-300 text-brand-500 shadow-sm focus:ring-brand-500"
                    />
                    <span>Pentadbir (Admin)</span>
                </label>
            @endif
            <x-input-error :messages="$errors->get('is_admin')" class="mt-2" />
        </div>
    </div>

    <!-- Kata Laluan -->
    <div>
        <x-input-label for="password" :value="$isEdit ? 'Kata Laluan Baharu (Pilihan)' : 'Kata Laluan'" />
        <x-text-input id="password" name="password" type="password" class="mt-1.5 block w-full" :required="! $isEdit" autocomplete="new-password" />
        @if ($isEdit)
            <p class="mt-1 text-xs text-muted">Biarkan kosong jika tidak ingin menukar kata laluan.</p>
        @endif
        <x-input-error :messages="$errors->get('password')" class="mt-2" />
    </div>

    <!-- Sahkan Kata Laluan -->
    <div>
        <x-input-label for="password_confirmation" value="Sahkan Kata Laluan" />
        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1.5 block w-full" :required="! $isEdit" autocomplete="new-password" />
        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-200 pt-5">
    <x-button variant="secondary" :href="route('admin.users.index')">
        Batal
    </x-button>
    <x-button variant="primary" type="submit">
        {{ $isEdit ? 'Kemaskini' : 'Simpan' }}
    </x-button>
</div>
