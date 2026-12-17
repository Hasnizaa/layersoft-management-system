<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMilestoneRequest extends FormRequest
{
    public function authorize(): bool { return (bool) $this->user(); }
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'due_date' => ['sometimes', 'required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }
}
