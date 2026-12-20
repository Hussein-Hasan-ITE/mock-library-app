<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchBooksRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * US-04 (add), US-06 (edit), US-08 (search), US-09 (details).
 */
class BookController extends Controller
{
    /**
     * US-08: all books, or a search by name (default), author or category.
     * Partial matches: "har" finds "Harry Potter".
     * The dashboard's book table uses this too (without "search").
     */
    public function index(SearchBooksRequest $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->input('search'));
        $by = $request->input('by', 'name');

        $books = Book::query()
            ->with('category')
            // when(): the closure runs only if $search isn't empty.
            ->when($search !== '', function ($query) use ($search, $by) {
                // LIKE is case-insensitive for English letters on both MySQL
                // (default collation) and SQLite, so "harry" finds "Harry".
                $pattern = '%'.$search.'%';

                match ($by) {
                    'author' => $query->where('author', 'like', $pattern),
                    'category' => $query->whereHas('category', fn ($q) => $q->where('name', 'like', $pattern)),
                    default => $query->where('name', 'like', $pattern),
                };
            })
            ->orderBy('name')
            ->get();

        $collection = BookResource::collection($books);

        if ($books->isEmpty()) {
            $message = $search !== '' ? __('messages.no_books_found') : __('messages.no_books');
            $collection->additional(['message' => $message]);
        }

        return $collection;
    }

    /**
     * US-09: book details. The borrower also gets is_favorite (the heart).
     */
    public function show(Request $request, Book $book): BookResource
    {
        $book->load('category');

        $user = $request->user();
        if ($user->isBorrower()) {
            $book->setAttribute('is_favorite', $user->favoriteBooks()->whereKey($book->id)->exists());
        }

        return new BookResource($book);
    }

    /**
     * US-04: owner adds a book.
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = Book::create($request->validated());

        return (new BookResource($book->load('category')))
            ->additional(['message' => __('messages.book_created')])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * US-06: owner edits a book. Old orders are not affected, because each
     * order keeps its own copy of the price in order_books.price.
     */
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $book->update($request->validated());

        return (new BookResource($book->load('category')))
            ->additional(['message' => __('messages.book_updated')]);
    }
}
