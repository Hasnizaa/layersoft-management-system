<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">Buat Tuntutan</h1>
    </x-slot>

    <x-page-header
        title="Borang Tuntutan Baharu"
        subtitle="Tambah item perbelanjaan dan muat naik resit sokongan."
    />

    <x-card>
        <form method="POST" action="{{ route('claims.store') }}" enctype="multipart/form-data">
            @csrf
            @include('claims._form')
        </form>
    </x-card>
</x-app-layout>
