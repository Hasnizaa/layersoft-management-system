@php
    $typeMeta = $leaveTypes->mapWithKeys(fn ($type) => [
        $type->id => [
            'requires_attachment' => (bool) $type->requires_attachment,
            'name' => $type->name,
        ],
    ]);

    $leaveTypeOptions = $leaveTypes->mapWithKeys(fn ($type) => [
        $type->id => $type->name.' ('.$type->code.')'.($type->requires_attachment ? ' - '.__('Attachment Required') : ''),
    ])->all();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-900">{{ __('Apply for Leave') }}</h1>
    </x-slot>

    <x-page-header
        :title="__('Leave Application Form')"
        :subtitle="__('Working days are calculated automatically (Saturdays and Sundays excluded).')"
    />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <form
                method="POST"
                action="{{ route('leave.store') }}"
                enctype="multipart/form-data"
                x-data="{
                    leaveTypeId: '{{ old('leave_type_id', $leaveTypes->first()?->id ?? '') }}',
                    startDate: '{{ old('start_date') }}',
                    endDate: '{{ old('end_date') }}',
                    typeMeta: @js($typeMeta),
                    get requiresAttachment() {
                        return Boolean(this.typeMeta[this.leaveTypeId]?.requires_attachment);
                    },
                    get workingDays() {
                        if (!this.startDate || !this.endDate) return 0;
                        const start = new Date(this.startDate + 'T00:00:00');
                        const end = new Date(this.endDate + 'T00:00:00');
                        if (end < start) return 0;
                        let count = 0;
                        const cur = new Date(start);
                        while (cur <= end) {
                            const day = cur.getDay();
                            if (day !== 0 && day !== 6) count++;
                            cur.setDate(cur.getDate() + 1);
                        }
                        return count;
                    }
                }"
                class="space-y-5"
            >
                @csrf

                <x-select
                    id="leave_type_id"
                    name="leave_type_id"
                    :label="__('Leave Type')"
                    :options="$leaveTypeOptions"
                    :selected="old('leave_type_id', $leaveTypes->first()?->id)"
                    x-model="leaveTypeId"
                    required
                />

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-input id="start_date" name="start_date" type="date" x-model="startDate" :label="__('Start Date')" required />
                    <x-input id="end_date" name="end_date" type="date" x-model="endDate" :label="__('End Date')" required />
                </div>

                <div class="rounded-control border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-ink">
                    {{ __('Estimated working days requested:') }}
                    <span class="font-bold text-gray-900" x-text="workingDays"></span> {{ __('dashboard.days') }}
                </div>

                <x-textarea
                    id="reason"
                    name="reason"
                    :label="__('Reason')"
                    :rows="3"
                    :value="old('reason')"
                    required
                />

                <div>
                    <x-input-label for="attachment" :value="__('Attachment (JPG, PNG, PDF - Max 5MB)')" />
                    <input
                        id="attachment"
                        name="attachment"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        x-bind:required="requiresAttachment"
                        class="mt-1.5 block w-full text-sm text-ink file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-600 hover:file:bg-brand-100"
                    />
                    <p x-show="requiresAttachment" class="mt-1 text-xs font-medium text-brand-600" style="display: none;">
                        {{ __('Medical certificate / attachment is required for this leave type.') }}
                    </p>
                    <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-5">
                    <x-button variant="secondary" :href="route('modules.leave')">
                        {{ __('Cancel') }}
                    </x-button>
                    <x-button variant="primary" type="submit">
                        {{ __('Submit Application') }}
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card class="h-fit">
            <x-slot name="header">
                <h3 class="text-base font-semibold text-gray-900">{{ __('Current Leave Balance (:year)', ['year' => $year]) }}</h3>
            </x-slot>

            <div class="space-y-3">
                @foreach ($balances as $balance)
                    <div class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 px-3.5 py-2.5 text-sm">
                        <span class="font-medium text-gray-800">{{ $balance->leaveType->name }}</span>
                        <span class="font-bold text-brand-600">{{ $balance->remainingDays() }} / {{ $balance->entitled_days }} {{ __('dashboard.days') }}</span>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
</x-app-layout>
