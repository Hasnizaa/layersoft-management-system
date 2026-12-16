<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Document|null $document */
        $document = $this->route('document');

        return $document !== null && (bool) $this->user()?->can('update', $document);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Document|null $document */
        $document = $this->route('document');
        $hasPricing = $document ? $document->hasPricing() : true;

        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'doc_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:doc_date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:doc_date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:255'],
            'discount' => $hasPricing ? ['nullable', 'numeric', 'min:0', 'max:9999999999.99'] : ['nullable'],
            'tax_rate' => $hasPricing ? ['nullable', 'numeric', 'min:0', 'max:100'] : ['nullable'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:2000'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.unit_price' => $hasPricing
                ? ['required', 'numeric', 'min:0', 'max:9999999999.99']
                : ['nullable'],
        ];
    }
}
