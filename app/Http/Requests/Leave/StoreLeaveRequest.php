<?php

namespace App\Http\Requests\Leave;

use App\Models\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canAccess('leave');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $leaveType = $this->filled('leave_type_id')
            ? LeaveType::query()->find($this->input('leave_type_id'))
            : null;

        $requiresAttachment = (bool) $leaveType?->requires_attachment;

        return [
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => [
                Rule::requiredIf($requiresAttachment),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'leave_type_id' => 'jenis cuti',
            'start_date' => 'tarikh mula',
            'end_date' => 'tarikh akhir',
            'reason' => 'sebab',
            'attachment' => 'lampiran',
        ];
    }
}
