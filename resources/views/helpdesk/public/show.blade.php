@php
    $resolvedView = view()->exists('layouts.public') ? 'layouts.public' : 'helpdesk.public.create';
@endphp
<x-dynamic-component :component="$resolvedView">
    <div class="space-y-6" x-data="{ showCloseModal: false }">
        <!-- Header Tiket -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="text-2xl font-bold font-mono text-gray-900 tracking-tight">{{ $ticket->number }}</span>
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold text-white shadow-2xs" style="background-color: {{ $ticket->statusColor() }}">{{ __('helpdesk.status.'.$ticket->status) }}</span>
                    </div>
                    <h1 class="mt-2 text-xl font-bold text-gray-900">{{ $ticket->subject }}</h1>
                </div>
                @if (session('status'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900 shadow-2xs">
                        {{ session('status') }}
                    </div>
                @endif
            </div>

            <!-- Grid Maklumat Responsif -->
            <div class="grid grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-gray-50/50 p-4 text-sm sm:grid-cols-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('helpdesk.status_label') }}</p>
                    <p class="mt-1 font-semibold text-gray-900">{{ __('helpdesk.status.'.$ticket->status) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('helpdesk.category') }}</p>
                    <p class="mt-1 font-semibold text-gray-900 break-words">{{ $ticket->category?->nameForLocale() ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('helpdesk.created_at') }}</p>
                    <p class="mt-1 font-semibold text-gray-900">{{ $ticket->created_at?->format('d/m/Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('helpdesk.last_activity') }}</p>
                    <p class="mt-1 font-semibold text-gray-900">{{ ($ticket->last_activity_at ?? $ticket->updated_at)?->format('d/m/Y H:i') }}</p>
                </div>
            </div>
        </div>

        <!-- Garis Masa / Perbualan -->
        <div class="space-y-4">
            <!-- Mesej Asal (Client) -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-brand-100 text-brand-700 font-bold flex items-center justify-center text-sm">
                            {{ mb_strtoupper(mb_substr($ticket->requester_name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">{{ $ticket->requester_name }}</p>
                            <p class="text-xs text-gray-500">{{ __('helpdesk.client') }}</p>
                        </div>
                    </div>
                    <span class="text-xs text-gray-500">{{ $ticket->created_at?->format('d/m/Y H:i') }}</span>
                </div>
                <div class="text-base text-gray-800 whitespace-pre-line leading-relaxed">{{ $ticket->description }}</div>
                
                @if ($ticket->attachments->isNotEmpty())
                    <div class="pt-4 border-t border-gray-100">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2.5">{{ __('helpdesk.attachments') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($ticket->attachments as $att)
                                <a href="{{ route('helpdesk.track.attachment', [$token, $att]) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-100 transition-colors">
                                    <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                    </svg>
                                    <span>{{ $att->original_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Balasan / Reply -->
            @foreach ($ticket->publicReplies as $reply)
                <div class="rounded-2xl border p-6 sm:p-8 shadow-sm space-y-4 {{ $reply->type === 'staff' ? 'border-brand-200 bg-brand-50/30' : 'border-gray-200 bg-white' }}">
                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-full font-bold flex items-center justify-center text-sm {{ $reply->type === 'staff' ? 'bg-brand-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                                {{ mb_strtoupper(mb_substr($reply->author_name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900">{{ $reply->author_name }}</p>
                                <p class="text-xs text-gray-500">{{ $reply->type === 'staff' ? __('helpdesk.staff') : __('helpdesk.you') }}</p>
                            </div>
                        </div>
                        <span class="text-xs text-gray-500">{{ $reply->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="text-base text-gray-800 whitespace-pre-line leading-relaxed">{{ $reply->body }}</div>

                    @if ($reply->attachments->isNotEmpty())
                        <div class="pt-4 border-t border-gray-100">
                            <div class="flex flex-wrap gap-2">
                                @foreach ($reply->attachments as $att)
                                    <a href="{{ route('helpdesk.track.attachment', [$token, $att]) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition-colors">
                                        <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                        </svg>
                                        <span>{{ $att->original_name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Kotak Balas atau Nota Ditutup -->
        @if (! $ticket->isClosed())
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 p-6 sm:p-10 space-y-6" x-data="{ replyFilesCount: 0 }">
                <h2 class="text-lg font-bold text-gray-900">{{ __('helpdesk.add_reply') }}</h2>
                <form method="POST" action="{{ route('helpdesk.track.reply', $token) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <div>
                        <textarea name="body" rows="6" class="block w-full rounded-xl border-gray-200 text-base shadow-xs focus:border-brand-500 focus:ring-brand-500 p-4" required maxlength="10000" placeholder="{{ __('helpdesk.reply_placeholder') }}">{{ old('body') }}</textarea>
                        <x-input-error :messages="$errors->get('body')" class="mt-1.5" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1.5">{{ __('helpdesk.attachments_optional') }}</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-2xl hover:border-brand-500 transition-colors bg-gray-50/50">
                            <div class="space-y-2 text-center">
                                <svg class="mx-auto h-10 w-10 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 48h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600 justify-center">
                                    <label for="reply_attachments" class="relative cursor-pointer rounded-md font-semibold text-brand-600 hover:text-brand-700">
                                        <span>{{ __('helpdesk.drag_drop_files') }}</span>
                                        <input id="reply_attachments" name="attachments[]" type="file" multiple class="sr-only" @change="replyFilesCount = $event.target.files.length">
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500">{{ __('helpdesk.attachments_help') }}</p>
                                <p class="text-xs font-medium text-brand-700" x-text="replyFilesCount > 0 ? replyFilesCount + ' {{ __('helpdesk.files_selected') }}' : ''"></p>
                            </div>
                        </div>
                        <x-input-error :messages="$errors->get('attachments.*')" class="mt-1.5" />
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                        <button type="submit" class="w-full sm:w-auto h-14 inline-flex items-center justify-center rounded-xl bg-brand-600 px-8 py-4 text-base font-semibold text-white shadow-md hover:bg-brand-700 transition-all">
                            {{ __('helpdesk.send_reply') }}
                        </button>

                        <button type="button" @click="showCloseModal = true" class="w-full sm:w-auto h-14 inline-flex items-center justify-center rounded-xl bg-white border border-gray-300 px-6 py-4 text-base font-semibold text-gray-700 shadow-2xs hover:bg-gray-50 transition-all">
                            {{ __('helpdesk.close_ticket') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Modal Pengesahan Tutup Tiket (Alpine) -->
            <div x-cloak x-show="showCloseModal" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
                <div @click.away="showCloseModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 sm:p-8 space-y-6">
                    <h3 class="text-xl font-bold text-gray-900">{{ __('helpdesk.close_ticket') }}</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">{{ __('helpdesk.confirm_close') }}</p>
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="showCloseModal = false" class="h-12 px-5 rounded-xl border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-all">
                            {{ __('helpdesk.back') }}
                        </button>
                        <form method="POST" action="{{ route('helpdesk.track.close', $token) }}">
                            @csrf
                            <button type="submit" class="h-12 px-6 rounded-xl bg-brand-600 text-sm font-semibold text-white shadow-md hover:bg-brand-700 transition-all">
                                {{ __('helpdesk.close_ticket') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-6 text-center text-sm font-medium text-gray-600 shadow-2xs">
                {{ __('helpdesk.ticket_is_closed') }}
            </div>
        @endif
    </div>
</x-dynamic-component>
