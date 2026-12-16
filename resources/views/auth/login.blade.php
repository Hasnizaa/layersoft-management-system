<x-guest-layout>
    <div class="mb-7">
        <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ __('Log In') }}</h1>
        <p class="mt-2 text-sm text-ink">
            {{ __('Enter your account details to access the system.') }}
        </p>
    </div>

    <!-- Status Sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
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
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata Laluan dengan Tunjuk/Sorok -->
        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" class="text-sm font-semibold text-gray-800" />
                @if (Route::has('password.request'))
                    <a
                        class="text-sm font-medium text-brand-600 hover:text-brand-700 transition focus:outline-none focus:underline"
                        href="{{ route('password.request') }}"
                    >
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>

            <div class="relative mt-1.5">
                <x-text-input
                    id="password"
                    class="block w-full h-12 rounded-xl pl-4 pr-12 text-base"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    name="password"
                    placeholder="{{ __('Enter your password') }}"
                    required
                    autocomplete="current-password"
                />

                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-muted hover:text-gray-700 focus:outline-none"
                    x-bind:aria-label="showPassword ? @js(__('Hide password')) : @js(__('Show password'))"
                >
                    <!-- Eye (Show) -->
                    <svg x-show="!showPassword" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <!-- Eye Slash (Hide) -->
                    <svg x-show="showPassword" style="display: none;" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Ingat Saya -->
        <div class="flex items-center">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="h-4 w-4 rounded border-gray-300 text-brand-500 shadow-sm focus:ring-brand-500"
                    name="remember"
                >
                <span class="ms-2.5 text-sm text-ink">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="pt-1">
            <x-button variant="primary" size="lg" class="w-full h-12 rounded-xl font-semibold">
                {{ __('Log In') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
