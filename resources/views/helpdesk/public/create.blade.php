<x-layouts.public>
    <div class="space-y-6">
        <!-- Header & Tabs -->
        <div class="border-b border-gray-200/80 pb-6">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ __('helpdesk.support_center') }}</h1>
            <p class="mt-1.5 text-base text-gray-600">{{ __('helpdesk.support_center_desc') }}</p>

            <div class="mt-6 flex items-center gap-2 border-b border-gray-200">
                <a href="{{ route('helpdesk.public.create') }}" class="border-b-2 border-brand-600 px-4 py-2.5 text-sm font-semibold text-brand-600">
                    {{ __('helpdesk.tab_submit') }}
                </a>
                <a href="{{ route('helpdesk.track.form') }}" class="border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700">
                    {{ __('helpdesk.tab_track') }}
                </a>
            </div>
        </div>

        @if (! $accepting)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800 shadow-xs">{{ __('helpdesk.not_accepting') }}</div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-10">
                <form method="POST" action="{{ route('helpdesk.public.store') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ filesCount: 0 }">
                    @csrf
                    <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="hidden" name="form_started_at" value="{{ time() }}">

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="requester_name" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.name') }} <span class="text-brand-600">*</span></label>
                            <input id="requester_name" name="requester_name" type="text" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('requester_name') }}" required maxlength="120" />
                            <x-input-error :messages="$errors->get('requester_name')" class="mt-1.5" />
                        </div>
                        <div>
                            <label for="requester_email" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.email') }} <span class="text-brand-600">*</span></label>
                            <input id="requester_email" name="requester_email" type="email" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('requester_email') }}" required maxlength="190" />
                            <x-input-error :messages="$errors->get('requester_email')" class="mt-1.5" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="requester_company" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.company_optional') }}</label>
                            <input id="requester_company" name="requester_company" type="text" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('requester_company') }}" maxlength="190" />
                            <x-input-error :messages="$errors->get('requester_company')" class="mt-1.5" />
                        </div>
                        <div>
                            <label for="requester_phone" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.phone_optional') }}</label>
                            <input id="requester_phone" name="requester_phone" type="text" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('requester_phone') }}" maxlength="40" />
                            <x-input-error :messages="$errors->get('requester_phone')" class="mt-1.5" />
                        </div>
                    </div>

                    <div>
                        <label for="category_id" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.category') }} <span class="text-brand-600">*</span></label>
                        <select id="category_id" name="category_id" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" required>
                            <option value="">{{ __('helpdesk.select_category') }}</option>
                            @foreach ($categories as $id => $name)
                                <option value="{{ $id }}" @selected(old('category_id') == $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.subject') }} <span class="text-brand-600">*</span></label>
                        <input id="subject" name="subject" type="text" class="block w-full h-12 rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 px-4" value="{{ old('subject') }}" required maxlength="190" />
                        <x-input-error :messages="$errors->get('subject')" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.message') }} <span class="text-brand-600">*</span></label>
                        <textarea id="description" name="description" rows="7" class="block w-full rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 p-4" required maxlength="10000" placeholder="{{ __('helpdesk.reply_placeholder') }}">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.attachments_optional') }}</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-2xl hover:border-brand-500 transition-colors bg-gray-50/50 relative">
                            <div class="space-y-2 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 48h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600 justify-center">
                                    <label for="attachments" class="relative cursor-pointer rounded-md font-semibold text-brand-600 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-brand-500 hover:text-brand-700">
                                        <span>{{ __('helpdesk.drag_drop_files') }}</span>
                                        <input id="attachments" name="attachments[]" type="file" multiple class="sr-only" @change="filesCount = $event.target.files.length">
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500">{{ __('helpdesk.attachments_help') }}</p>
                                <p class="text-xs font-medium text-brand-700" x-text="filesCount > 0 ? filesCount + ' {{ __('helpdesk.files_selected') }}' : ''"></p>
                            </div>
                        </div>
                        <x-input-error :messages="$errors->get('attachments')" class="mt-1.5" />
                        <x-input-error :messages="$errors->get('attachments.*')" class="mt-1.5" />
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full h-14 inline-flex items-center justify-center rounded-xl bg-brand-600 px-8 py-4 text-base font-semibold text-white shadow-md hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-all">
                            {{ __('helpdesk.submit') }}
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-layouts.public>
