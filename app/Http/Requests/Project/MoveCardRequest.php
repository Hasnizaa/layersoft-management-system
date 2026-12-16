<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class MoveCardRequest extends FormRequest
{
    public function authorize(): bool { return (bool) $this->user(); }
    public function rules(): array
    {
        return [
            'board_list_id' => ['required', 'integer', 'exists:board_lists,id'],
            'position' => ['required', 'integer', 'min:0'],
        ];
    }
}
