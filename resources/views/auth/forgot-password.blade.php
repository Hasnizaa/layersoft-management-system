<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ __('Forgot Password') }}</h1>
        <p class="mt-2 text-sm text-ink leading-relaxed">
            {{ __('Enter your email address and we will send you a link to reset your password.') }}
        </p>
    </div>

    <!-- Status Sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <!-- Alamat E-mel -->
        <div>
            <x-input-label for="email" :value="__('Email')" class="text-sm font-semibold text-gray-800" />
            <x-text-input
                id="email"
                class="mt-1.5 block w-full h-12 rounded-xl px-4 text-base"
                type="email"
                name="email"
                :value="old('email')"
                placeholder="nama@layersoft.test"
                required
                autofocus
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="space-y-3 pt-1">
            <x-button variant="primary" size="lg" class="w-full h-12 rounded-xl font-semibold">
                {{ __('Send Reset Link') }}
            </x-button>

            <div class="text-center">
                <a href="{{ route('login') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700 transition">
                    &larr; {{ __('Back to Log In') }}
                </a>
            </div>
        </div>
    </form>
</x-guest-layout>
