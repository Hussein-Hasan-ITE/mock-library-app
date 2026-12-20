<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US-10: confirm the cart as an order.
 *
 * Body:
 * {
 *   "address": {"city": "...", "area": "...", "street": "...", "details": "..."},
 *   "books": [{"book_id": 1, "due_date": "2027-01-10"}, ...]
 * }
 *
 * Here we only check the shape of the data. That the books are exactly
 * the cart's books, and that they are available, is checked in
 * OrderController@store because it needs the database.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // A return date must be between tomorrow and 30 days after today
        // (the order day). Dates are compared in the app timezone.
        $tomorrow = now()->addDay()->toDateString();
        $lastDay = now()->addDays(config('library.max_borrow_days'))->toDateString();

        return [
            'address' => ['required', 'array'],
            'address.city' => ['required', 'string', 'max:255'],
            'address.area' => ['required', 'string', 'max:255'],
            'address.street' => ['required', 'string', 'max:255'],
            'address.details' => ['required', 'string', 'max:255'],

            'books' => ['required', 'array', 'min:1'],
            // distinct: one copy of each book per order.
            'books.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
            'books.*.due_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$tomorrow,
                'before_or_equal:'.$lastDay,
            ],
        ];
    }

    public function messages(): array
    {
        $max = config('library.max_borrow_days');

        return [
            'books.*.due_date.after_or_equal' => "يجب أن يكون تاريخ الإرجاع بين الغد و{$max} يومًا من اليوم.",
            'books.*.due_date.before_or_equal' => "يجب أن يكون تاريخ الإرجاع بين الغد و{$max} يومًا من اليوم.",
            'books.*.book_id.distinct' => 'لا يمكن طلب أكثر من نسخة واحدة من الكتاب نفسه.',
        ];
    }
}
