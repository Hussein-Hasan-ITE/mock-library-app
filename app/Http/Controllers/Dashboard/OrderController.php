<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The owner's order management: US-12 (manage orders), US-13 (record a
 * returned book) and US-15 (the new-orders bell).
 * Every route here is protected by the 'role:owner' middleware.
 */
class OrderController extends Controller
{
    /**
     * US-12: all orders, newest first, optionally filtered by status.
     */
    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with('user')
            ->withCount('orderBooks')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $collection = OrderResource::collection($orders);

        return $orders->isEmpty()
            ? $collection->additional(['message' => __('messages.no_orders')])
            : $collection;
    }

    /**
     * US-12: order details. US-15: opening the details marks the order as
     * seen, so the bell count goes down by one.
     */
    public function show(Order $order): OrderResource
    {
        if ($order->seen_at === null) {
            $order->update(['seen_at' => now()]);
        }

        return new OrderResource($order->load(['user', 'orderBooks.book', 'address'])->loadCount('orderBooks'));
    }

    /**
     * US-15: the bell. The dashboard calls this every ~30 seconds (polling)
     * and shows "count" on the bell; "data" is the dropdown list.
     */
    public function unseen(): JsonResponse
    {
        $orders = Order::with('user')
            ->whereNull('seen_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'count' => $orders->count(),
            'data' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'borrower_name' => $order->user->name,
                'created_at' => $order->created_at->toIso8601String(),
            ]),
        ]);
    }

    /**
     * US-12: move the order one step forward:
     * Preparing -> Shipped -> Delivered. No skipping, no going back.
     *
     * On "Shipped" each book's quantity goes down by 1, after checking a
     * second time that every book still has a copy (team decision): two
     * "Preparing" orders may want the last copy, and without this check the
     * quantity could go negative.
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        $requested = OrderStatus::from($request->input('status'));

        // A transaction: the status change and the quantity changes are saved
        // together or not at all.
        $order = DB::transaction(function () use ($order, $requested) {
            // Re-read the order with a lock, so two quick clicks on "Shipped"
            // can't both pass the check and reduce the quantities twice.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $next = $order->status->next();

            if ($next === null) {
                throw ValidationException::withMessages([
                    'status' => __('messages.status_final', ['status' => $order->status->label()]),
                ]);
            }

            if ($requested !== $next) {
                throw ValidationException::withMessages([
                    'status' => __('messages.status_not_next', [
                        'from' => $order->status->label(),
                        'to' => $requested->label(),
                        'next' => $next->label(),
                    ]),
                ]);
            }

            if ($next === OrderStatus::Shipped) {
                $books = Book::whereIn('id', $order->orderBooks()->pluck('book_id'))->lockForUpdate()->get();

                $unavailable = $books->reject->isAvailable();
                if ($unavailable->isNotEmpty()) {
                    // Nothing changes; the order stays "Preparing".
                    throw ValidationException::withMessages([
                        'status' => __('messages.books_unavailable_for_shipping', [
                            'books' => $unavailable->pluck('name')->join('، '),
                        ]),
                    ]);
                }

                foreach ($books as $book) {
                    $book->decrement('available_quantity');
                }

                $order->shipped_at = now();
            }

            if ($next === OrderStatus::Delivered) {
                // The borrowing period and the reminders (US-14) start now.
                $order->delivered_at = now();
            }

            $order->status = $next;
            $order->save();

            return $order;
        });

        return (new OrderResource($order->load(['user', 'orderBooks.book', 'address'])->loadCount('orderBooks')))
            ->additional(['message' => __('messages.status_updated', ['status' => $order->status->label()])]);
    }

    /**
     * US-12: payment status goes from Unpaid to Paid only, independent of
     * the order status.
     */
    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Order $order): OrderResource
    {
        if ($order->payment_status === PaymentStatus::Paid) {
            throw ValidationException::withMessages(['payment_status' => __('messages.already_paid')]);
        }

        $order->update(['payment_status' => PaymentStatus::Paid]);

        return (new OrderResource($order->load(['user', 'orderBooks.book', 'address'])->loadCount('orderBooks')))
            ->additional(['message' => __('messages.payment_updated')]);
    }

    /**
     * US-13: record that one book of a delivered order came back.
     * Saves the actual return date and puts the copy back on the shelf.
     */
    public function returnBook(Order $order, Book $book): OrderResource
    {
        DB::transaction(function () use ($order, $book) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== OrderStatus::Delivered) {
                throw ValidationException::withMessages(['status' => __('messages.return_needs_delivered')]);
            }

            // 404 if this book isn't part of this order.
            $orderBook = $order->orderBooks()->where('book_id', $book->id)->lockForUpdate()->firstOrFail();

            if ($orderBook->isReturned()) {
                throw ValidationException::withMessages(['book_id' => __('messages.already_returned')]);
            }

            $orderBook->update(['returned_at' => today()]);
            $book->increment('available_quantity');
            // Returned books get no more reminders: the reminder command only
            // looks at rows where returned_at is NULL.
        });

        return (new OrderResource($order->load(['user', 'orderBooks.book', 'address'])->loadCount('orderBooks')))
            ->additional(['message' => __('messages.book_returned')]);
    }
}
