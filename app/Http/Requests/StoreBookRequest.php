<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US-04: add a book. All six fields are required.
 */
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'author' => ['required', 'string', 'max:255'],
            // On add the quantity must be at least 1.
            'available_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }
}
