@php
    $isEdit = isset($claim);
    $oldItems = old('items');
    if (is_array($oldItems)) {
        $initialItems = collect($oldItems)->values()->map(fn ($item, $idx) => [
            'id' => $item['id'] ?? null,
            'description' => $item['description'] ?? '',
            'amount' => $item['amount'] ?? '',
            'has_receipt' => false,
        ])->all();
    } elseif ($isEdit && $claim->items->isNotEmpty()) {
        $initialItems = $claim->items->map(fn ($item) => [
            'id' => $item->id,
            'description' => $item->description,
            'amount' => number_format((float) $item->amount, 2, '.', ''),
            'has_receipt' => (bool) $item->receipt_path,
        ])->values()->all();
    } else {
        $initialItems = [
            ['id' => null, 'description' => '', 'amount' => '', 'has_receipt' => false],
        ];
    }
@endphp

<div
    x-data="{
        items: @js($initialItems),
        addRow() {
            this.items.push({ id: null, description: '', amount: '', has_receipt: false });
        },
        removeRow(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        get totalAmount() {
            return this.items.reduce((sum, item) => {
                const val = parseFloat(item.amount);
                return sum + (isNaN(val) ? 0 : val);
            }, 0).toFixed(2);
        }
    }"
    class="space-y-6"
>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="title" value="Tajuk Tuntutan" />
            <x-text-input id="title" name="title" type="text" class="mt-1.5 block w-full" :value="old('title', $claim->title ?? '')" placeholder="cth: Tuntutan Perjalanan Mac" required />
            <x-input-error :messages="$errors->get('title')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="claim_date" value="Tarikh Tuntutan" />
            <x-text-input id="claim_date" name="claim_date" type="date" class="mt-1.5 block w-full" :value="old('claim_date', isset($claim) ? $claim->claim_date->format('Y-m-d') : now()->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('claim_date')" class="mt-2" />
        </div>
    </div>

    <div class="border-t border-gray-200 pt-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-semibold text-gray-900">Senarai Item</h3>
                <p class="text-xs text-ink">Muat naik resit bagi setiap item jika ada (JPG, PNG, PDF - Maks 5MB).</p>
            </div>
            <x-button variant="secondary" type="button" size="sm" @click="addRow()">
                + Tambah Item
            </x-button>
        </div>

        <x-input-error :messages="$errors->get('items')" class="mb-3" />

        <div class="space-y-3">
            <template x-for="(item, index) in items" :key="index">
                <div class="rounded-xl border border-gray-200 bg-gray-50/60 p-4">
                    <input type="hidden" x-bind:name="'items[' + index + '][id]'" x-model="item.id" />

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-12 items-start">
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-medium text-gray-700">Keterangan</label>
                            <input
                                type="text"
                                x-bind:name="'items[' + index + '][description]'"
                                x-model="item.description"
                                required
                                placeholder="cth: Tol &amp; Petrol"
                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                            />
                        </div>

                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-700">Jumlah (RM)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                x-bind:name="'items[' + index + '][amount]'"
                                x-model="item.amount"
                                required
                                placeholder="0.00"
                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"
                            />
                        </div>

                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-700">Resit (Pilihan)</label>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                x-bind:name="'items[' + index + '][receipt]'"
                                class="mt-1 block w-full text-xs text-ink file:mr-2 file:rounded-md file:border-0 file:bg-brand-50 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600"
                            />
                            <p x-show="item.has_receipt" class="mt-1 text-xs text-emerald-700" style="display: none;">
                                Resit sedia ada disimpan (muat naik baharu untuk ganti).
                            </p>
                        </div>

                        <div class="sm:col-span-1 flex sm:justify-end sm:pt-6">
                            <button
                                type="button"
                                @click="removeRow(index)"
                                x-bind:disabled="items.length <= 1"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-40"
                            >
                                Buang
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        @if ($errors->has('items.*'))
            <div class="mt-3 rounded-lg border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm text-brand-700">
                Sila semak semula medan item (keterangan, jumlah sah &gt; 0, dan fail resit jpg/png/pdf maks 5MB).
            </div>
        @endif

        <div class="mt-5 flex items-center justify-end gap-3 rounded-xl bg-gray-50 px-4 py-3 border border-gray-200">
            <span class="text-sm font-medium text-ink">Jumlah Keseluruhan:</span>
            <span class="text-xl font-bold text-brand-600">RM <span x-text="totalAmount"></span></span>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-5">
        <x-button variant="secondary" :href="route('modules.claim')">
            Batal
        </x-button>
        <x-button variant="primary" type="submit">
            {{ $isEdit ? 'Kemaskini Tuntutan' : 'Hantar Tuntutan' }}
        </x-button>
    </div>
</div>
