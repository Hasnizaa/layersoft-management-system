<?php

namespace App\Http\Requests\Helpdesk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requester_name' => is_string($this->requester_name) ? trim($this->requester_name) : $this->requester_name,
            'requester_email' => is_string($this->requester_email) ? trim(strtolower($this->requester_email)) : $this->requester_email,
            'subject' => is_string($this->subject) ? trim($this->subject) : $this->subject,
        ]);
    }

    public function rules(): array
    {
        $maxFiles = (int) config('helpdesk.attachments.max_files', 5);
        $maxKb = (int) config('helpdesk.attachments.max_kb', 10240);
        $mimes = implode(',', (array) config('helpdesk.attachments.mimes', []));

        return [
            'requester_name' => ['required', 'string', 'max:120'],
            'requester_email' => ['required', 'email', 'max:190'],
            'requester_company' => ['nullable', 'string', 'max:190'],
            'requester_phone' => ['nullable', 'string', 'max:40'],
            'category_id' => ['required', 'integer', Rule::exists('ticket_categories', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:190'],
            'description' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:'.$maxFiles],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimetypes:image/jpeg,image/png,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip,application/x-zip-compressed,text/plain', 'mimes:'.$mimes],
            'website' => ['nullable', 'string', 'max:0'], // honeypot
            'form_started_at' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.*.mimes' => __('helpdesk.invalid_attachment_type'),
            'attachments.*.max' => __('helpdesk.attachment_too_large'),
        ];
    }
}
