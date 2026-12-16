<x-app-layout>
    <x-slot name="header">{{ $document->full_number }}</x-slot>

    <div x-data="{ showVoidModal: false }">
        <x-page-header
            :title="$document->full_number"
            :subtitle="__('documents.types.' . $document->doc_type) . ' • ' . $document->customer->name"
        >
            <x-slot name="actions">
                <x-button variant="secondary" size="sm" :href="route('modules.documents', ['type' => $document->doc_type])">
                    {{ __('documents.back') }}
                </x-button>

                <x-button variant="secondary" size="sm" :href="route('documents.pdf', $document)">
                    {{ __('documents.download_pdf') }}
                </x-button>

                <x-button variant="secondary" size="sm" :href="route('documents.docx', $document)">
                    {{ __('documents.download_docx') }}
                </x-button>

                @can('update', $document)
                    <x-button variant="secondary" size="sm" :href="route('documents.edit', $document)">
                        {{ __('documents.edit') }}
                    </x-button>
                @endcan

                @can('issue', $document)
                    <form method="POST" action="{{ route('documents.issue', $document) }}" class="inline" onsubmit="return confirm('{{ __('documents.confirm_issue') }}')">
                        @csrf
                        <x-button type="submit" variant="primary" size="sm">
                            {{ __('documents.issue') }}
                        </x-button>
                    </form>
                @endcan

                @can('revise', $document)
                    <form method="POST" action="{{ route('documents.revise', $document) }}" class="inline" onsubmit="return confirm('{{ __('documents.confirm_revise') }}')">
                        @csrf
                        <x-button type="submit" variant="primary" size="sm">
                            {{ __('documents.revise') }}
                        </x-button>
                    </form>
                @endcan

                @can('void', $document)
                    <x-button type="button" variant="danger" size="sm" @click="showVoidModal = true">
                        {{ __('documents.void') }}
                    </x-button>
                @endcan
            </x-slot>
        </x-page-header>

        {{-- VOID Banner --}}
        @if ($document->isVoid())
            <div class="mb-6 rounded-xl border-2 border-rose-300 bg-rose-50 p-4 text-rose-900">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-base font-bold tracking-wide uppercase">{{ __('documents.void_banner_title') }}</div>
                        <p class="mt-1 text-sm">
                            <span class="font-semibold">{{ __('documents.void_reason') }}:</span>
                            {{ $document->void_reason }}
                        </p>
                        @if ($document->voider && $document->voided_at)
                            <p class="mt-1 text-xs text-rose-700">
                                {{ __('documents.voided_by_at', ['name' => $document->voider->name, 'date' => $document->voided_at->format('d/m/Y H:i')]) }}
                            </p>
                        @endif
                    </div>
                    <span class="rounded-lg border-2 border-rose-600 px-3 py-1 text-lg font-extrabold tracking-widest text-rose-600">
                        VOID
                    </span>
                </div>
            </div>
        @elseif ($document->isSuperseded())
            <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 flex items-center justify-between gap-4">
                <div>
                    <div class="font-semibold">{{ __('documents.superseded_banner_title') }}</div>
                    <p class="text-sm text-amber-800">{{ __('documents.superseded_banner_text') }}</p>
                </div>
                <x-badge status="superseded">{{ __('documents.superseded') }}</x-badge>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Main Document Card --}}
            <div class="lg:col-span-9 space-y-6">
                <x-card>
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-5">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wider text-brand-600">
                                {{ $document->documentTitle() }}
                            </div>
                            <h3 class="mt-1 text-2xl font-bold text-gray-900 {{ $document->isVoid() ? 'line-through text-rose-700' : '' }}">
                                {{ $document->full_number }}
                            </h3>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <x-badge :status="$document->status">{{ __('status.' . $document->status) }}</x-badge>
                                @if ($document->revision > 0)
                                    <x-badge status="brand">{{ __('documents.revision_label', ['rev' => sprintf('%02d', $document->revision)]) }}</x-badge>
                                @endif
                                @if ($document->isSuperseded())
                                    <x-badge status="superseded">{{ __('documents.superseded') }}</x-badge>
                                @endif
                            </div>
                        </div>

                        <dl class="text-sm text-right space-y-1">
                            <div>
                                <dt class="inline text-ink">{{ __('documents.date') }}:</dt>
                                <dd class="inline font-medium text-gray-900">{{ $document->doc_date->format('d/m/Y') }}</dd>
                            </div>
                            @if ($document->doc_type === \App\Models\Document::TYPE_INV && $document->due_date)
                                <div>
                                    <dt class="inline text-ink">{{ __('documents.due_date') }}:</dt>
                                    <dd class="inline font-medium text-gray-900">{{ $document->due_date->format('d/m/Y') }}</dd>
                                </div>
                            @endif
                            @if ($document->doc_type === \App\Models\Document::TYPE_QUO && $document->valid_until)
                                <div>
                                    <dt class="inline text-ink">{{ __('documents.valid_until') }}:</dt>
                                    <dd class="inline font-medium text-gray-900">{{ $document->valid_until->format('d/m/Y') }}</dd>
                                </div>
                            @endif
                            @if ($document->reference_no)
                                <div>
                                    <dt class="inline text-ink">{{ __('documents.reference_no') }}:</dt>
                                    <dd class="inline font-medium text-gray-900">{{ $document->reference_no }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    {{-- Customer & Subject --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 py-5 border-b border-gray-200 text-sm">
                        <div>
                            <div class="text-xs font-semibold uppercase text-ink mb-1">
                                {{ $document->doc_type === \App\Models\Document::TYPE_DO ? __('documents.deliver_to') : __('documents.bill_to') }}
                            </div>
                            <div class="font-semibold text-gray-900">{{ $document->customer->name }}</div>
                            @if ($document->customer->reg_no)
                                <div class="text-xs text-ink">{{ $document->customer->reg_no }}</div>
                            @endif
                            @if ($document->customer->address)
                                <div class="mt-1 whitespace-pre-line text-gray-700">{{ $document->customer->address }}</div>
                            @endif
                            @if ($document->customer->contact_person)
                                <div class="mt-1 text-gray-700">{{ __('customers.contact_person') }}: {{ $document->customer->contact_person }}</div>
                            @endif
                            @if ($document->customer->phone || $document->customer->email)
                                <div class="mt-0.5 text-xs text-ink">
                                    {{ implode(' | ', array_filter([$document->customer->phone, $document->customer->email])) }}
                                </div>
                            @endif
                        </div>

                        <div>
                            @if ($document->subject)
                                <div class="text-xs font-semibold uppercase text-ink mb-1">{{ __('documents.subject') }}</div>
                                <div class="font-medium text-gray-900">{{ $document->subject }}</div>
                            @endif
                            <div class="mt-3 text-xs text-ink">
                                {{ __('documents.created_by') }}: <span class="font-medium text-gray-700">{{ $document->creator->name }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Items Table --}}
                    <div class="py-5">
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs uppercase text-ink">
                                    <tr>
                                        <th class="px-4 py-3 text-center w-12">#</th>
                                        <th class="px-4 py-3 text-left">{{ __('documents.item_description') }}</th>
                                        <th class="px-4 py-3 text-right w-24">{{ __('documents.item_quantity') }}</th>
                                        <th class="px-4 py-3 text-center w-24">{{ __('documents.item_unit') }}</th>
                                        @if ($document->hasPricing())
                                            <th class="px-4 py-3 text-right w-32">{{ __('documents.item_unit_price') }}</th>
                                            <th class="px-4 py-3 text-right w-32">{{ __('documents.item_amount') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($document->items as $index => $item)
                                        <tr>
                                            <td class="px-4 py-3 text-center text-ink align-top">{{ $index + 1 }}</td>
                                            <td class="px-4 py-3 text-gray-900 whitespace-pre-line align-top">{{ $item->description }}</td>
                                            <td class="px-4 py-3 text-right text-gray-800 align-top">{{ number_format((float) $item->quantity, 2) }}</td>
                                            <td class="px-4 py-3 text-center text-gray-700 align-top">{{ $item->unit ?: '—' }}</td>
                                            @if ($document->hasPricing())
                                                <td class="px-4 py-3 text-right text-gray-800 align-top whitespace-nowrap">
                                                    {{ $currency }} {{ number_format((float) $item->unit_price, 2) }}
                                                </td>
                                                <td class="px-4 py-3 text-right font-medium text-gray-900 align-top whitespace-nowrap">
                                                    {{ $currency }} {{ number_format((float) $item->amount, 2) }}
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Totals (Only for Priced Documents) --}}
                    @if ($document->hasPricing())
                        <div class="flex justify-end pb-5 border-b border-gray-200">
                            <dl class="w-full max-w-xs space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-ink">{{ __('documents.subtotal') }}</dt>
                                    <dd class="font-medium text-gray-900">{{ $currency }} {{ number_format((float) $document->subtotal, 2) }}</dd>
                                </div>
                                @if ((float) $document->discount > 0)
                                    <div class="flex justify-between">
                                        <dt class="text-ink">{{ __('documents.discount') }}</dt>
                                        <dd class="font-medium text-rose-700">- {{ $currency }} {{ number_format((float) $document->discount, 2) }}</dd>
                                    </div>
                                @endif
                                @if ((float) $document->tax_rate > 0 || (float) $document->tax_amount > 0)
                                    <div class="flex justify-between">
                                        <dt class="text-ink">{{ __('documents.tax_amount') }} ({{ number_format((float) $document->tax_rate, 2) }}%)</dt>
                                        <dd class="font-medium text-gray-900">{{ $currency }} {{ number_format((float) $document->tax_amount, 2) }}</dd>
                                    </div>
                                @endif
                                <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-bold text-gray-900">
                                    <dt>{{ __('documents.total') }}</dt>
                                    <dd class="text-brand-600">{{ $currency }} {{ number_format((float) $document->total, 2) }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif

                    {{-- Notes & Terms --}}
                    @if ($document->notes || $document->terms)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-5 text-sm">
                            @if ($document->notes)
                                <div>
                                    <div class="text-xs font-semibold uppercase text-ink mb-1">{{ __('documents.notes') }}</div>
                                    <div class="whitespace-pre-line text-gray-700">{{ $document->notes }}</div>
                                </div>
                            @endif
                            @if ($document->terms)
                                <div>
                                    <div class="text-xs font-semibold uppercase text-ink mb-1">{{ __('documents.terms') }}</div>
                                    <div class="whitespace-pre-line text-gray-700">{{ $document->terms }}</div>
                                </div>
                            @endif
                        </div>
                    @endif
                </x-card>
            </div>

            {{-- Revision History Sidebar --}}
            <div class="lg:col-span-3 space-y-6">
                <x-card>
                    <h4 class="text-sm font-semibold text-gray-900 mb-3">{{ __('documents.revision_history') }}</h4>
                    <ul class="space-y-2.5 text-sm">
                        @foreach ($revisions as $rev)
                            <li class="rounded-lg border p-3 {{ $rev->id === $document->id ? 'border-brand-300 bg-brand-50/40' : 'border-gray-200 hover:bg-gray-50' }}">
                                <a href="{{ route('documents.show', $rev) }}" class="block">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-gray-900">{{ $rev->full_number }}</span>
                                        <x-badge :status="$rev->status">{{ __('status.' . $rev->status) }}</x-badge>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between text-xs text-ink">
                                        <span>{{ $rev->created_at->format('d/m/Y H:i') }}</span>
                                        @if ($rev->is_latest)
                                            <span class="font-medium text-brand-600">{{ __('documents.latest') }}</span>
                                        @endif
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            </div>
        </div>

        {{-- Void Modal (Admin only) --}}
        @can('void', $document)
            <div
                x-show="showVoidModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div @click.away="showVoidModal = false" class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-lg font-bold text-gray-900">{{ __('documents.void_modal_title', ['number' => $document->full_number]) }}</h3>
                    <p class="mt-1 text-sm text-ink">{{ __('documents.void_modal_subtitle') }}</p>

                    <form method="POST" action="{{ route('documents.void', $document) }}" class="mt-4">
                        @csrf
                        <div>
                            <x-input-label for="void_reason" :value="__('documents.void_reason')" />
                            <textarea
                                id="void_reason"
                                name="void_reason"
                                rows="3"
                                required
                                minlength="3"
                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-rose-500 focus:ring-rose-500"
                                placeholder="{{ __('documents.void_reason_placeholder') }}"
                            >{{ old('void_reason') }}</textarea>
                            <x-input-error :messages="$errors->get('void_reason')" class="mt-2" />
                        </div>

                        <div class="mt-5 flex justify-end gap-2">
                            <x-button type="button" variant="secondary" size="sm" @click="showVoidModal = false">
                                {{ __('documents.cancel') }}
                            </x-button>
                            <x-button type="submit" variant="danger" size="sm">
                                {{ __('documents.confirm_void_btn') }}
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>
