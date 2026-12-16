@php
    $isEdit = isset($document);
    $initialDocType = old('doc_type', $isEdit ? $document->doc_type : ($docType ?? 'QUO'));

    $initialItems = old('items');
    if (! is_array($initialItems) || count($initialItems) === 0) {
        if ($isEdit && $document->items->isNotEmpty()) {
            $initialItems = $document->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit' => (string) ($item->unit ?? ''),
                'unit_price' => (string) $item->unit_price,
            ])->values()->all();
        } else {
            $initialItems = [[
                'description' => '',
                'quantity' => '1',
                'unit' => 'unit',
                'unit_price' => '0.00',
            ]];
        }
    }

    $initialDiscount = old('discount', $isEdit ? (string) $document->discount : '0.00');
    $initialTaxRate = old('tax_rate', $isEdit ? (string) $document->tax_rate : (string) ($defaultTaxRate ?? 0));
    $initialTerms = old('terms', $isEdit ? (string) ($document->terms ?? '') : (string) ($defaultTerms ?? ''));
    $initialNotes = old('notes', $isEdit ? (string) ($document->notes ?? '') : (string) ($defaultNotes ?? ''));
    $termsByType = $defaultTermsByType ?? config('documents.default_terms', []);
@endphp

<div
    x-data="{
        docType: @js($initialDocType),
        isEdit: @js($isEdit),
        items: @js($initialItems),
        discount: @js($initialDiscount),
        taxRate: @js($initialTaxRate),
        terms: @js($initialTerms),
        termsByType: @js($termsByType),
        get hasPricing() {
            return this.docType !== 'DO';
        },
        onTypeChange() {
            if (!this.isEdit && this.termsByType[this.docType]) {
                this.terms = this.termsByType[this.docType];
            }
        },
        addItem() {
            this.items.push({ description: '', quantity: '1', unit: 'unit', unit_price: '0.00' });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        lineAmount(item) {
            const qty = parseFloat(item.quantity) || 0;
            const price = parseFloat(item.unit_price) || 0;
            return Math.round(qty * price * 100) / 100;
        },
        get subtotal() {
            if (!this.hasPricing) return 0;
            return this.items.reduce((sum, item) => sum + this.lineAmount(item), 0);
        },
        get clampedDiscount() {
            const d = Math.max(0, parseFloat(this.discount) || 0);
            return Math.min(d, this.subtotal);
        },
        get taxAmount() {
            if (!this.hasPricing) return 0;
            const taxable = Math.max(0, this.subtotal - this.clampedDiscount);
            const rate = Math.max(0, parseFloat(this.taxRate) || 0);
            return Math.round((taxable * rate / 100) * 100) / 100;
        },
        get grandTotal() {
            if (!this.hasPricing) return 0;
            const taxable = Math.max(0, this.subtotal - this.clampedDiscount);
            return Math.round((taxable + this.taxAmount) * 100) / 100;
        },
        formatMoney(val) {
            return (Number(val) || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }"
>
    {{-- Header Fields --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
            <x-input-label for="doc_type" :value="__('documents.doc_type')" />
            @if ($isEdit)
                <div class="mt-1 flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm font-medium text-gray-800">
                    <span>{{ __('documents.types.' . $document->doc_type) }}</span>
                    <span class="text-xs text-ink">({{ $document->full_number }})</span>
                </div>
            @else
                <select
                    id="doc_type"
                    name="doc_type"
                    x-model="docType"
                    @change="onTypeChange()"
                    class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
                    required
                >
                    @foreach (\App\Models\Document::TYPES as $typeCode)
                        <option value="{{ $typeCode }}">{{ __('documents.types.' . $typeCode) }} ({{ $typeCode }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('doc_type')" class="mt-2" />
            @endif
        </div>

        <div class="md:col-span-2">
            <div class="flex items-center justify-between">
                <x-input-label for="customer_id" :value="__('documents.customer')" />
                <a href="{{ route('documents.customers.create') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                    + {{ __('customers.add_new_link') }}
                </a>
            </div>
            <select
                id="customer_id"
                name="customer_id"
                class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
                required
            >
                <option value="">{{ __('documents.select_customer') }}</option>
                @foreach ($customers as $customer)
                    <option
                        value="{{ $customer->id }}"
                        @selected((string) old('customer_id', $isEdit ? $document->customer_id : '') === (string) $customer->id)
                    >
                        {{ $customer->name }}@if ($customer->reg_no) ({{ $customer->reg_no }})@endif
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="doc_date" :value="__('documents.date')" />
            <x-text-input
                id="doc_date"
                name="doc_date"
                type="date"
                class="mt-1 block w-full"
                :value="old('doc_date', $isEdit ? $document->doc_date->format('Y-m-d') : now()->format('Y-m-d'))"
                required
            />
            <x-input-error :messages="$errors->get('doc_date')" class="mt-2" />
        </div>

        <div x-show="docType === 'INV'" x-cloak>
            <x-input-label for="due_date" :value="__('documents.due_date')" />
            <x-text-input
                id="due_date"
                name="due_date"
                type="date"
                class="mt-1 block w-full"
                :value="old('due_date', $isEdit ? $document->due_date?->format('Y-m-d') : '')"
            />
            <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
        </div>

        <div x-show="docType === 'QUO'" x-cloak>
            <x-input-label for="valid_until" :value="__('documents.valid_until')" />
            <x-text-input
                id="valid_until"
                name="valid_until"
                type="date"
                class="mt-1 block w-full"
                :value="old('valid_until', $isEdit ? $document->valid_until?->format('Y-m-d') : '')"
            />
            <x-input-error :messages="$errors->get('valid_until')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="reference_no" :value="__('documents.reference_no')" />
            <x-text-input
                id="reference_no"
                name="reference_no"
                type="text"
                class="mt-1 block w-full"
                :value="old('reference_no', $isEdit ? $document->reference_no : '')"
                :placeholder="__('documents.reference_placeholder')"
            />
            <x-input-error :messages="$errors->get('reference_no')" class="mt-2" />
        </div>

        <div class="md:col-span-3">
            <x-input-label for="subject" :value="__('documents.subject')" />
            <x-text-input
                id="subject"
                name="subject"
                type="text"
                class="mt-1 block w-full"
                :value="old('subject', $isEdit ? $document->subject : '')"
            />
            <x-input-error :messages="$errors->get('subject')" class="mt-2" />
        </div>
    </div>

    {{-- Line Items --}}
    <div class="mt-8">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-base font-semibold text-gray-900">{{ __('documents.items') }}</h3>
                <p x-show="!hasPricing" x-cloak class="text-xs text-ink mt-0.5">
                    {{ __('documents.do_no_price_hint') }}
                </p>
            </div>
            <x-button type="button" variant="secondary" size="sm" @click="addItem()">
                + {{ __('documents.add_item') }}
            </x-button>
        </div>

        <x-input-error :messages="$errors->get('items')" class="mb-3" />

        <div class="overflow-x-auto rounded-xl border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-ink">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">#</th>
                        <th class="px-3 py-3 text-left">{{ __('documents.item_description') }}</th>
                        <th class="px-3 py-3 text-right w-28">{{ __('documents.item_quantity') }}</th>
                        <th class="px-3 py-3 text-left w-28">{{ __('documents.item_unit') }}</th>
                        <th class="px-3 py-3 text-right w-36" x-show="hasPricing">{{ __('documents.item_unit_price') }} ({{ $currency }})</th>
                        <th class="px-3 py-3 text-right w-36" x-show="hasPricing">{{ __('documents.item_amount') }} ({{ $currency }})</th>
                        <th class="px-3 py-3 text-center w-16"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    <template x-for="(item, index) in items" :key="index">
                        <tr>
                            <td class="px-3 py-2.5 text-center text-ink align-top pt-4" x-text="index + 1"></td>
                            <td class="px-3 py-2.5 align-top">
                                <textarea
                                    :name="`items[${index}][description]`"
                                    x-model="item.description"
                                    rows="2"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
                                    required
                                ></textarea>
                            </td>
                            <td class="px-3 py-2.5 align-top">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    :name="`items[${index}][quantity]`"
                                    x-model="item.quantity"
                                    class="w-full rounded-lg border-gray-300 text-right text-sm focus:border-brand-500 focus:ring-brand-500"
                                    required
                                />
                            </td>
                            <td class="px-3 py-2.5 align-top">
                                <input
                                    type="text"
                                    :name="`items[${index}][unit]`"
                                    x-model="item.unit"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
                                    placeholder="unit"
                                />
                            </td>
                            <td class="px-3 py-2.5 align-top" x-show="hasPricing">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :name="hasPricing ? `items[${index}][unit_price]` : null"
                                    :disabled="!hasPricing"
                                    x-model="item.unit_price"
                                    class="w-full rounded-lg border-gray-300 text-right text-sm focus:border-brand-500 focus:ring-brand-500"
                                    :required="hasPricing"
                                />
                            </td>
                            <td class="px-3 py-2.5 text-right font-medium text-gray-900 align-top pt-4 whitespace-nowrap" x-show="hasPricing">
                                <span x-text="formatMoney(lineAmount(item))"></span>
                            </td>
                            <td class="px-3 py-2.5 text-center align-top pt-3">
                                <button
                                    type="button"
                                    @click="removeItem(index)"
                                    :disabled="items.length === 1"
                                    class="text-rose-600 hover:text-rose-800 disabled:opacity-30 text-xs font-medium px-2 py-1"
                                    title="{{ __('documents.remove_item') }}"
                                >
                                    &times;
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Totals (Hidden for DO) --}}
    <div x-show="hasPricing" x-cloak class="mt-6 flex justify-end">
        <div class="w-full max-w-md rounded-xl border border-gray-200 bg-gray-50/70 p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-ink">{{ __('documents.subtotal') }}</span>
                <span class="font-medium text-gray-900">{{ $currency }} <span x-text="formatMoney(subtotal)"></span></span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <label for="discount" class="text-ink">{{ __('documents.discount') }} ({{ $currency }})</label>
                <input
                    id="discount"
                    type="number"
                    step="0.01"
                    min="0"
                    :name="hasPricing ? 'discount' : null"
                    :disabled="!hasPricing"
                    x-model="discount"
                    class="w-36 rounded-lg border-gray-300 text-right text-sm focus:border-brand-500 focus:ring-brand-500"
                />
            </div>

            <div class="flex items-center justify-between gap-4">
                <label for="tax_rate" class="text-ink">{{ __('documents.tax_rate') }} (%)</label>
                <input
                    id="tax_rate"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                    :name="hasPricing ? 'tax_rate' : null"
                    :disabled="!hasPricing"
                    x-model="taxRate"
                    class="w-36 rounded-lg border-gray-300 text-right text-sm focus:border-brand-500 focus:ring-brand-500"
                />
            </div>

            <div class="flex items-center justify-between">
                <span class="text-ink">{{ __('documents.tax_amount') }}</span>
                <span class="font-medium text-gray-900">{{ $currency }} <span x-text="formatMoney(taxAmount)"></span></span>
            </div>

            <div class="border-t border-gray-200 pt-3 flex items-center justify-between text-base font-bold text-gray-900">
                <span>{{ __('documents.total') }}</span>
                <span class="text-brand-600">{{ $currency }} <span x-text="formatMoney(grandTotal)"></span></span>
            </div>
        </div>
    </div>

    {{-- Notes & Terms --}}
    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="notes" :value="__('documents.notes')" />
            <textarea
                id="notes"
                name="notes"
                rows="3"
                class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
            >{{ $initialNotes }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="terms" :value="__('documents.terms')" />
            <textarea
                id="terms"
                name="terms"
                rows="3"
                x-model="terms"
                class="mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-brand-500 focus:ring-brand-500"
            ></textarea>
            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-3">
        <x-button variant="secondary" :href="$isEdit ? route('documents.show', $document) : route('modules.documents')">
            {{ __('documents.cancel') }}
        </x-button>
        <x-button type="submit" variant="primary">
            {{ $submitLabel }}
        </x-button>
    </div>
</div>
