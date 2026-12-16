<?php

namespace App\Http\Requests\Memo;

use App\Models\Memo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Memo $memo */
        $memo = $this->route('memo');
        $categories = array_keys(config('memo.categories', []));
        $mode = $memo?->isCreated() ? 'create' : 'upload';

        $rules = [
            'ref_no' => ['required', 'string', 'max:100', Rule::unique(Memo::class, 'ref_no')->ignore($memo->id)],
            'title' => ['required', 'string', 'max:255'],
            'memo_date' => ['required', 'date'],
            'category' => ['required', 'string', Rule::in($categories)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if ($mode === 'create') {
            $rules['to'] = ['required', 'string', 'max:255'];
            $rules['from'] = ['required', 'string', 'max:255'];
            $rules['body'] = ['required', 'string', 'max:50000'];
            $rules['file'] = ['prohibited'];
        } else {
            $rules['file'] = ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'];
            $rules['to'] = ['nullable', 'string', 'max:255'];
            $rules['from'] = ['nullable', 'string', 'max:255'];
            $rules['body'] = ['nullable', 'string', 'max:50000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ref_no' => __('memos.ref_no'),
            'title' => __('memos.memo_title'),
            'memo_date' => __('memos.date'),
            'category' => __('memos.category'),
            'description' => __('memos.description'),
            'file' => __('memos.file'),
            'to' => __('memos.to'),
            'from' => __('memos.from'),
            'body' => __('memos.content'),
        ];
    }
}
