<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * US-10 (first half): the borrower's cart, stored on the server so it
 * survives closing the app. Every query starts from $request->user(), so a
 * borrower can only ever see or change their own cart.
 */
class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $books = $request->user()->cartBooks()->with('category')->orderBy('cart_books.id')->get();

        return response()->json([
            'data' => BookResource::collection($books),
            // US-10: the total shown before confirming = sum of book prices.
            'total_price' => number_format((float) $books->sum('price'), 2, '.', ''),
            'message' => $books->isEmpty() ? __('messages.cart_empty') : null,
        ]);
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        $user = $request->user();
        $book = Book::findOrFail($request->input('book_id'));

        // The app disables the button for unavailable books; the server
        // checks again because the frontend can't be trusted.
        if (! $book->isAvailable()) {
            throw ValidationException::withMessages(['book_id' => __('messages.book_unavailable_for_cart')]);
        }

        if ($user->cartBooks()->whereKey($book->id)->exists()) {
            throw ValidationException::withMessages(['book_id' => __('messages.already_in_cart')]);
        }

        try {
            $user->cartBooks()->attach($book->id);
        } catch (UniqueConstraintViolationException) {
            // Two taps at the same moment: the unique key stopped the second one.
            throw ValidationException::withMessages(['book_id' => __('messages.already_in_cart')]);
        }

        return response()->json(['message' => __('messages.cart_added')], 201);
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        $removed = $request->user()->cartBooks()->detach($book->id);

        if ($removed === 0) {
            return response()->json(['message' => __('messages.not_in_cart')], 404);
        }

        return response()->json(['message' => __('messages.cart_removed')]);
    }
}
