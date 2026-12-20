<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\BookResource;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * US-05 (add category) and US-07 (browse by category).
 */
class CategoryController extends Controller
{
    /**
     * US-07: the home screen's categories (also the dashboard's list for
     * the "category" field of a book).
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::withCount('books')->orderBy('name')->get();

        return CategoryResource::collection($categories);
    }

    /**
     * US-05: owner adds a category. It is available immediately.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category))
            ->additional(['message' => __('messages.category_created')])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * US-07: the books of one category. Out-of-stock books are included
     * (marked unavailable). An empty category returns a message.
     */
    public function books(Category $category): AnonymousResourceCollection
    {
        $books = $category->books()->with('category')->orderBy('name')->get();

        $collection = BookResource::collection($books);

        return $books->isEmpty()
            ? $collection->additional(['message' => __('messages.category_empty')])
            : $collection;
    }
}
