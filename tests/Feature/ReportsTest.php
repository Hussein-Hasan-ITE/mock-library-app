<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-19 (borrowed books report) and US-20 (orders report).
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 3, 15)->setTime(12, 0));
    }

    private function order(string $date, array $books, OrderStatus $status = OrderStatus::Preparing, PaymentStatus $payment = PaymentStatus::Unpaid): Order
    {
        $order = Order::factory()->create(['created_at' => $date, 'status' => $status, 'payment_status' => $payment]);
        foreach ($books as $book) {
            OrderBook::factory()->for($order)->for($book)->create();
        }

        return $order;
    }

    public function test_borrowed_books_counts_books_by_order_date_with_top_books(): void
    {
        $a = Book::factory()->create(['name' => 'A']);
        $b = Book::factory()->create(['name' => 'B']);
        $c = Book::factory()->create(['name' => 'C']);
        $this->order('2027-03-01 10:00:00', [$a, $b]);
        $this->order('2027-03-10 23:59:00', [$a]);
        $this->order('2027-03-20 09:00:00', [$a, $c]);
        $this->order('2027-02-28 23:00:00', [$c, $b]); // outside the period
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/borrowed-books?from=2027-03-01&to=2027-03-10&top=2')
            ->assertOk()
            ->assertJsonPath('data.total_borrowed_books', 3)  // 3 books, from 2 orders
            ->assertJsonCount(2, 'data.top_books')
            ->assertJsonPath('data.top_books.0.name', 'A')
            ->assertJsonPath('data.top_books.0.borrow_count', 2)
            ->assertJsonPath('data.top_books.1.name', 'B');
    }

    public function test_default_period_is_this_month(): void
    {
        $book = Book::factory()->create();
        $this->order('2027-03-02 10:00:00', [$book]);
        $this->order('2027-02-02 10:00:00', [$book]);
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/borrowed-books')
            ->assertJsonPath('data.from', '2027-03-01')
            ->assertJsonPath('data.to', '2027-03-31')
            ->assertJsonPath('data.total_borrowed_books', 1);
    }

    public function test_quick_option_this_week_starts_on_saturday(): void
    {
        $this->actingAsOwner();

        // 2027-03-15 is a Monday; the week is Saturday 13 to Friday 19.
        $this->getJson('/api/dashboard/reports/orders?period=this_week')
            ->assertJsonPath('data.from', '2027-03-13')
            ->assertJsonPath('data.to', '2027-03-19');
    }

    public function test_start_after_end_returns_a_message(): void
    {
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/borrowed-books?from=2027-03-10&to=2027-03-01')
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.start_after_end'));
    }

    public function test_no_borrowings_returns_a_message(): void
    {
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/borrowed-books')
            ->assertOk()
            ->assertJsonPath('data.total_borrowed_books', 0)
            ->assertJsonPath('message', __('messages.no_borrowings'));
    }

    public function test_orders_report_counts_by_current_status_and_payment(): void
    {
        $book = Book::factory()->create();
        $this->order('2027-03-01 10:00:00', [$book], OrderStatus::Preparing);
        $this->order('2027-03-02 10:00:00', [$book], OrderStatus::Shipped, PaymentStatus::Paid);
        $this->order('2027-03-03 10:00:00', [$book], OrderStatus::Delivered, PaymentStatus::Paid);
        $this->order('2027-03-04 10:00:00', [$book], OrderStatus::Delivered);
        $this->order('2027-04-01 10:00:00', [$book]); // outside
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/orders?from=2027-03-01&to=2027-03-31')
            ->assertOk()
            ->assertJsonPath('data.total_orders', 4)
            ->assertJsonPath('data.by_status', ['preparing' => 1, 'shipped' => 1, 'delivered' => 2])
            ->assertJsonPath('data.by_payment_status', ['unpaid' => 2, 'paid' => 2]);
    }

    public function test_no_orders_in_period_returns_a_message(): void
    {
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/reports/orders')
            ->assertJsonPath('data.total_orders', 0)
            ->assertJsonPath('message', __('messages.no_orders_in_period'));
    }

    public function test_reports_are_owner_only(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/dashboard/reports/orders')->assertForbidden();
        $this->getJson('/api/dashboard/reports/borrowed-books')->assertForbidden();
    }
}
