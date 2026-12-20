<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-13: the owner records a returned book.
 */
class ReturnBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_returning_a_book_records_the_date_and_adds_one_copy(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 5));
        $book = Book::factory()->create(['available_quantity' => 0]);
        $order = Order::factory()->status(OrderStatus::Delivered)->create();
        OrderBook::factory()->for($order)->for($book)->create();
        $this->actingAsOwner();

        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$book->id}/return")
            ->assertOk()
            ->assertJsonPath('data.books.0.is_returned', true)
            ->assertJsonPath('data.books.0.returned_at', '2027-01-05');

        $this->assertSame(1, $book->fresh()->available_quantity);
    }

    public function test_only_when_the_order_is_delivered(): void
    {
        $book = Book::factory()->create(['available_quantity' => 0]);
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        OrderBook::factory()->for($order)->for($book)->create();
        $this->actingAsOwner();

        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$book->id}/return")
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.return_needs_delivered'));

        $this->assertSame(0, $book->fresh()->available_quantity);
    }

    public function test_a_book_cannot_be_returned_twice(): void
    {
        $book = Book::factory()->create(['available_quantity' => 0]);
        $order = Order::factory()->status(OrderStatus::Delivered)->create();
        OrderBook::factory()->for($order)->for($book)->create();
        $this->actingAsOwner();

        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$book->id}/return")->assertOk();
        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$book->id}/return")
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.already_returned'));

        $this->assertSame(1, $book->fresh()->available_quantity);
    }

    public function test_a_book_that_is_not_in_the_order_returns_404(): void
    {
        $order = Order::factory()->status(OrderStatus::Delivered)->create();
        $other = Book::factory()->create();
        $this->actingAsOwner();

        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$other->id}/return")->assertNotFound();
    }

    public function test_borrower_cannot_record_a_return(): void
    {
        $user = $this->actingAsBorrower();
        $book = Book::factory()->create();
        $order = Order::factory()->for($user)->status(OrderStatus::Delivered)->create();
        OrderBook::factory()->for($order)->for($book)->create();

        $this->postJson("/api/dashboard/orders/{$order->id}/books/{$book->id}/return")->assertForbidden();
    }
}
