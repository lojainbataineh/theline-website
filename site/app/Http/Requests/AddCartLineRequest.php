<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddCartLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Shape checks only; the cart checks the item, its options and the required groups against the catalogue.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'qty' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'values' => ['sometimes', 'array', 'max:30'],
            'values.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:'.config('shop.note_max_length')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.max' => __('shop.note_long'),
        ];
    }
}
