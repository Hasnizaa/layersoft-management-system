<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class MoveListRequest extends FormRequest
{
    public function authorize(): bool { return (bool) $this->user(); }
    public function rules(): array { return ['position' => ['required', 'integer', 'min:0']]; }
}
