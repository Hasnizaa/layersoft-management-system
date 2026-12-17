<?php

namespace App\Http\Requests\Helpdesk;

use Illuminate\Foundation\Http\FormRequest;

class PublicReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxFiles = (int) config('helpdesk.attachments.max_files', 5);
        $maxKb = (int) config('helpdesk.attachments.max_kb', 10240);
        $mimes = implode(',', (array) config('helpdesk.attachments.mimes', []));

        return [
            'body' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:'.$maxFiles],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ];
    }
}
