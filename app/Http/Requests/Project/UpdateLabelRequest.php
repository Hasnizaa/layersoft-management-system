<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLabelRequest extends FormRequest
{
    public function authorize(): bool { return (bool) $this->user(); }
    public function rules(): array
    {
        $colors = array_keys(config('projects.label_colors', []));
        return [
            'name' => ['nullable', 'string', 'max:50'],
            'color' => ['sometimes', 'required', 'string', Rule::in($colors)],
        ];
    }
}
