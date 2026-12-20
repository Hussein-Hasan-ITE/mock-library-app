<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-12: the owner manages orders.
 */
class ManageOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function orderWithBooks(OrderStatus $status, Book ...$books): Order
    {
        $order = Order::factory()->status($status)->create();
        foreach ($books as $book) {
            OrderBook::factory()->for($order)->for($book)->create();
        }

        return $order;
    }

    public function test_owner_sees_all_orders_newest_first_with_borrower_info(): void
    {
        $borrower = User::factory()->create(['name' => 'رنا', 'mobile' => '0933333333']);
        $old = Order::factory()->for($borrower)->create(['created_at' => now()->subDay()]);
        $new = Order::factory()->create();
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.1.borrower.name', 'رنا')
            ->assertJsonPath('data.1.borrower.mobile', '0933333333');
    }

    public function test_owner_filters_orders_by_status(): void
    {
        Order::factory()->create();
        $shipped = Order::factory()->status(OrderStatus::Shipped)->create();
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/orders?status=shipped')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $shipped->id);

        $this->getJson('/api/dashboard/orders?status=lost')->assertUnprocessable();
    }

    public function test_shipped_reduces_the_quantity_of_each_book(): void
    {
        $a = Book::factory()->create(['available_quantity' => 3]);
        $b = Book::factory()->create(['available_quantity' => 1]);
        $order = $this->orderWithBooks(OrderStatus::Preparing, $a, $b);
        $this->actingAsOwner();

        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped');

        $this->assertSame(2, $a->fresh()->available_quantity);
        $this->assertSame(0, $b->fresh()->available_quantity);
        $this->assertNotNull($order->fresh()->shipped_at);
    }

    public function test_second_availability_check_on_shipped(): void
    {
        // Two "Preparing" orders want the last copy. The first ships; the second must not.
        $book = Book::factory()->create(['name' => 'Cosmos', 'available_quantity' => 1]);
        $first = $this->orderWithBooks(OrderStatus::Preparing, $book);
        $second = $this->orderWithBooks(OrderStatus::Preparing, $book);
        $this->actingAsOwner();

        $this->patchJson("/api/dashboard/orders/{$first->id}/status", ['status' => 'shipped'])->assertOk();

        $this->patchJson("/api/dashboard/orders/{$second->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.books_unavailable_for_shipping', ['books' => 'Cosmos']));

        $this->assertSame(0, $book->fresh()->available_quantity); // never negative
        $this->assertSame(OrderStatus::Preparing, $second->fresh()->status);
    }

    public function test_status_moves_forward_only_without_skipping(): void
    {
        $order = $this->orderWithBooks(OrderStatus::Preparing, Book::factory()->create());
        $this->actingAsOwner();

        // Skipping Shipped is refused.
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'delivered'])->assertUnprocessable();
        // Setting the same status again is refused.
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'preparing'])->assertUnprocessable();

        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])->assertOk();
        // Going back is refused.
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'preparing'])->assertUnprocessable();

        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('data.status_label', 'مستلمة');
        $this->assertNotNull($order->fresh()->delivered_at);

        // Delivered is final.
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.status_final', ['status' => 'مستلمة']));
    }

    public function test_shipping_twice_does_not_reduce_quantities_twice(): void
    {
        $book = Book::factory()->create(['available_quantity' => 5]);
        $order = $this->orderWithBooks(OrderStatus::Preparing, $book);
        $this->actingAsOwner();

        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])->assertOk();
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])->assertUnprocessable();

        $this->assertSame(4, $book->fresh()->available_quantity);
    }

    public function test_payment_status_goes_from_unpaid_to_paid_only(): void
    {
        $order = Order::factory()->create();
        $this->actingAsOwner();

        $this->patchJson("/api/dashboard/orders/{$order->id}/payment-status", ['payment_status' => 'unpaid'])
            ->assertUnprocessable();

        $this->patchJson("/api/dashboard/orders/{$order->id}/payment-status", ['payment_status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'preparing'); // independent of the order status

        $this->patchJson("/api/dashboard/orders/{$order->id}/payment-status", ['payment_status' => 'paid'])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.already_paid'));

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_changes_are_visible_to_the_borrower(): void
    {
        $borrower = User::factory()->create();
        $order = Order::factory()->for($borrower)->create();
        OrderBook::factory()->for($order)->create();
        $this->actingAsOwner();
        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])->assertOk();

        $this->actingAs($borrower);
        $this->getJson("/api/orders/{$order->id}")->assertJsonPath('data.status', 'shipped');
    }

    public function test_old_orders_keep_their_price_after_the_book_is_edited(): void
    {
        $book = Book::factory()->create(['price' => 5000]);
        $order = $this->orderWithBooks(OrderStatus::Preparing, $book);
        $order->orderBooks()->update(['price' => 5000]);
        $this->actingAsOwner();

        $this->putJson("/api/books/{$book->id}", ['price' => 9000])->assertOk();

        $this->getJson("/api/dashboard/orders/{$order->id}")->assertJsonPath('data.books.0.price', '5000.00');
    }
}
