<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Pengesahan E-mel</h1>
        <p class="mt-2 text-sm text-ink leading-relaxed">
            Sila sahkan alamat e-mel anda dengan mengklik pautan yang telah dihantar. Jika belum menerima e-mel, klik butang di bawah untuk menghantar semula.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            Pautan pengesahan baharu telah dihantar ke alamat e-mel anda.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button variant="primary" size="lg" class="w-full h-12 rounded-xl font-semibold">
                Hantar Semula E-mel Pengesahan
            </x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="text-sm font-medium text-ink hover:text-brand-600 transition underline">
                Log Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
