<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * US-16 (add/remove favorite) and US-17 (favorites page).
 */
class FavoriteController extends Controller
{
    /**
     * US-17: my favorites, the most recently added first. Unavailable
     * books stay in the list, marked "currently unavailable"; because the
     * availability is read live from books, it updates by itself.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $books = $request->user()->favoriteBooks()
            ->with('category')
            ->orderByDesc('favorites.created_at')
            ->orderByDesc('favorites.id')
            ->get()
            ->each(fn (Book $book) => $book->setAttribute('is_favorite', true));

        $collection = BookResource::collection($books);

        return $books->isEmpty()
            ? $collection->additional(['message' => __('messages.no_favorites')])
            : $collection;
    }

    /**
     * US-16: add to favorites (filled heart). Unavailable books are allowed.
     * Adding twice is harmless: syncWithoutDetaching never makes duplicates.
     */
    public function store(Request $request, Book $book): JsonResponse
    {
        $request->user()->favoriteBooks()->syncWithoutDetaching([$book->id]);

        return response()->json(['message' => __('messages.favorite_added'), 'is_favorite' => true], 201);
    }

    /**
     * US-16 / US-17: remove from favorites (empty heart).
     */
    public function destroy(Request $request, Book $book): JsonResponse
    {
        $request->user()->favoriteBooks()->detach($book->id);

        return response()->json(['message' => __('messages.favorite_removed'), 'is_favorite' => false]);
    }
}
