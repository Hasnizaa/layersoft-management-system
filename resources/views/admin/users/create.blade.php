<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">Tambah Pengguna</h1>
    </x-slot>

    <x-page-header
        title="Tambah Pengguna Baharu"
        subtitle="Isi maklumat staf atau pentadbir untuk mendaftar akaun baharu."
    />

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            @include('admin.users._form')
        </form>
    </x-card>
</x-app-layout>
