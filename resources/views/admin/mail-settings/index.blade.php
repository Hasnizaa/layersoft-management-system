<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('mail_settings.title') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('mail_settings.title')"
        :subtitle="__('mail_settings.subtitle')"
    />

    <div class="max-w-4xl space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($showsDeliveryWarning)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <div>
                    <p class="font-semibold">{{ __('mail_settings.warning_title') }}</p>
                    <p class="mt-0.5">{{ __('mail_settings.warning', ['mailer' => $mailer]) }}</p>
                </div>
            </div>
        @endif

        <x-card>
            <x-slot name="header">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('mail_settings.config_title') }}</h2>
                    <span class="text-xs text-muted">{{ __('mail_settings.read_only') }}</span>
                </div>
            </x-slot>

            <dl class="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    ['label' => __('mail_settings.mailer'), 'value' => $mailer],
                    ['label' => __('mail_settings.host'), 'value' => $host],
                    ['label' => __('mail_settings.port'), 'value' => $port],
                    ['label' => __('mail_settings.scheme'), 'value' => $scheme],
                    ['label' => __('mail_settings.username'), 'value' => $username],
                    ['label' => __('mail_settings.from_address'), 'value' => $fromAddress],
                    ['label' => __('mail_settings.from_name'), 'value' => $fromName],
                ] as $row)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-muted">{{ $row['label'] }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ filled($row['value']) ? $row['value'] : __('mail_settings.not_configured') }}</dd>
                    </div>
                @endforeach
            </dl>

            <p class="mt-5 flex items-center gap-2 rounded-lg bg-gray-50 px-3 py-2 text-xs text-ink">
                <svg class="h-4 w-4 shrink-0 text-muted" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
                {{ __('mail_settings.password_note') }}
            </p>
        </x-card>

        <x-card>
            <x-slot name="header">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">{{ __('mail_settings.test_title') }}</h2>
                    <p class="mt-1 text-sm text-ink">{{ __('mail_settings.test_help') }}</p>
                </div>
            </x-slot>

            <form method="POST" action="{{ route('admin.mail-settings.test') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                @csrf
                <div class="flex-1">
                    <x-text-input
                        type="email"
                        name="email"
                        :value="old('email', auth()->user()->email)"
                        :placeholder="__('mail_settings.test_email')"
                        class="w-full"
                        required
                    />
                    @error('email')
                        <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <x-button variant="primary" type="submit">{{ __('mail_settings.send_test') }}</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
