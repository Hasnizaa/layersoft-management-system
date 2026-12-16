<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">Edit Pengguna: {{ $user->name }}</h1>
    </x-slot>

    <x-page-header
        :title="'Edit Pengguna: ' . $user->name"
        subtitle="Kemaskini maklumat profil, peranan atau kata laluan pengguna."
    />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')
            @include('admin.users._form', ['user' => $user])
        </form>
    </x-card>
</x-app-layout>
