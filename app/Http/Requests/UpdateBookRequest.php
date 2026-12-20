<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US-06: edit a book. Any of the six fields may be sent ("sometimes"),
 * with the same rules as adding, except that the quantity may be 0
 * (out of stock, waiting for copies).
 */
class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'available_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'price' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:99999999'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
        ];
    }
}
