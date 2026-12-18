<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'events' => ['nullable', 'array'],
            'events.*' => ['array'],
            'events.*.via_database' => ['sometimes', 'boolean'],
            'events.*.via_mail' => ['sometimes', 'boolean'],
        ];
    }
}
