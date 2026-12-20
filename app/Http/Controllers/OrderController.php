<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The borrower's orders: US-10 (place an order) and US-11 (my orders).
 * A borrower can only view orders; status changes are owner-only
 * (teacher's correction), so there is no update method here.
 */
class OrderController extends Controller
{
    /**
     * US-11: my orders, newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Starting from $request->user()->orders() means other borrowers'
        // orders can never appear here.
        $orders = $request->user()->orders()
            ->withCount('orderBooks')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $collection = OrderResource::collection($orders);

        return $orders->isEmpty()
            ? $collection->additional(['message' => __('messages.no_orders')])
            : $collection;
    }

    /**
     * US-11: one of my orders with its books, due dates and address.
     * Someone else's order id gives 404, as if it didn't exist.
     */
    public function show(Request $request, string $order): OrderResource
    {
        $order = $request->user()->orders()
            ->with(['orderBooks.book', 'address'])
            ->withCount('orderBooks')
            ->findOrFail($order);

        return new OrderResource($order);
    }

    /**
     * US-10: confirm the cart as an order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();
        $cartBookIds = $user->cartBooks()->pluck('books.id')->sort()->values();

        if ($cartBookIds->isEmpty()) {
            throw ValidationException::withMessages(['books' => __('messages.cart_empty')]);
        }

        // book_id => due_date, from the request.
        $dueDates = collect($request->validated('books'))->pluck('due_date', 'book_id');

        // The order is the cart: every cart book needs a due date, and no
        // book outside the cart may be sent.
        if ($dueDates->keys()->map(fn ($id) => (int) $id)->sort()->values()->all() !== $cartBookIds->all()) {
            throw ValidationException::withMessages(['books' => __('messages.cart_mismatch')]);
        }

        // A transaction: the order, its books, its address and emptying the
        // cart all succeed together, or (on any error) none of them happen.
        $order = DB::transaction(function () use ($user, $request, $cartBookIds, $dueDates) {
            // lockForUpdate(): the rows stay locked until the transaction ends,
            // so the quantities we check can't change under our feet.
            $books = Book::whereIn('id', $cartBookIds)->lockForUpdate()->get();

            // Rejected with the names of the unavailable books (US-10).
            $unavailable = $books->reject->isAvailable();
            if ($unavailable->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'books' => __('messages.books_unavailable', ['books' => $unavailable->pluck('name')->join('، ')]),
                ]);
            }

            // Note: quantities are NOT reduced here. They go down when the
            // owner marks the order "Shipped" (course requirement).
            $order = $user->orders()->create([
                'total_price' => $books->sum('price'),
            ]);

            foreach ($books as $book) {
                $order->orderBooks()->create([
                    'book_id' => $book->id,
                    'price' => $book->price, // keep today's price (US-06)
                    'due_date' => $dueDates[$book->id],
                ]);
            }

            $order->address()->create($request->validated('address'));

            // Empty the cart.
            $user->cartBooks()->detach();

            return $order;
        });

        $order->load(['orderBooks.book', 'address'])->loadCount('orderBooks');

        return (new OrderResource($order))
            ->additional(['message' => __('messages.order_created')])
            ->response()
            ->setStatusCode(201);
    }
}
