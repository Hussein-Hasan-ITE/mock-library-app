<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Models\Order;
use App\Models\OrderBook;
use Illuminate\Http\JsonResponse;

/**
 * US-19 (borrowed books report) and US-20 (orders report), for the owner.
 * Both count by the ORDER date (orders.created_at), not the Shipped date.
 */
class ReportController extends Controller
{
    /**
     * US-19: how many books were borrowed in the period, and the top N.
     * Each book in an order is one borrowing (an order has one copy per book).
     */
    public function borrowedBooks(ReportRequest $request): JsonResponse
    {
        [$from, $to] = $request->period();
        $top = (int) $request->input('top', config('library.report_top_books'));

        // Every order_books row whose order was placed inside the period.
        $inPeriod = OrderBook::query()
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', [$from, $to]));

        $total = (clone $inPeriod)->count();

        $topBooks = (clone $inPeriod)
            ->selectRaw('book_id, COUNT(*) as borrow_count')
            ->groupBy('book_id')
            ->orderByDesc('borrow_count')
            ->orderBy('book_id')
            ->limit($top)
            ->with('book:id,name,author')
            ->get()
            ->map(fn (OrderBook $row) => [
                'book_id' => $row->book_id,
                'name' => $row->book->name,
                'author' => $row->book->author,
                'borrow_count' => (int) $row->borrow_count,
            ]);

        return response()->json([
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'total_borrowed_books' => $total,
                'top_books' => $topBooks,
            ],
            'message' => $total === 0 ? __('messages.no_borrowings') : null,
        ]);
    }

    /**
     * US-20: how many orders were placed in the period, split by their
     * CURRENT status and payment status.
     */
    public function orders(ReportRequest $request): JsonResponse
    {
        [$from, $to] = $request->period();

        $orders = Order::whereBetween('created_at', [$from, $to]);

        $byStatus = (clone $orders)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $byPayment = (clone $orders)->selectRaw('payment_status, COUNT(*) as total')->groupBy('payment_status')->pluck('total', 'payment_status');

        $total = (clone $orders)->count();

        return response()->json([
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'total_orders' => $total,
                // Every status is listed, with 0 when there are none.
                'by_status' => collect(OrderStatus::cases())->mapWithKeys(
                    fn (OrderStatus $s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]
                ),
                'by_payment_status' => collect(PaymentStatus::cases())->mapWithKeys(
                    fn (PaymentStatus $s) => [$s->value => (int) ($byPayment[$s->value] ?? 0)]
                ),
            ],
            'message' => $total === 0 ? __('messages.no_orders_in_period') : null,
        ]);
    }
}
