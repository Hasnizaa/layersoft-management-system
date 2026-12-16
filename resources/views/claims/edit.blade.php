<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">Edit Tuntutan</h1>
    </x-slot>

    <x-page-header
        :title="'Edit Tuntutan: ' . $claim->title"
        subtitle="Tuntutan boleh diubah suai selagi status masih menunggu."
    />

    <x-card>
        <form method="POST" action="{{ route('claims.update', $claim) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('claims._form', ['claim' => $claim])
        </form>
    </x-card>
</x-app-layout>
