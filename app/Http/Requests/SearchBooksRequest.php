<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US-08: search. "by" is the option above the search box:
 * name (default), author or category.
 */
class SearchBooksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'by' => ['nullable', 'in:name,author,category'],
        ];
    }
}
