<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-11: the borrower's orders (view only).
 */
class MyOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_sees_only_their_orders_newest_first(): void
    {
        $user = $this->actingAsBorrower();
        $old = Order::factory()->for($user)->create(['created_at' => now()->subDays(2)]);
        $new = Order::factory()->for($user)->create(['created_at' => now()->subDay()]);
        OrderBook::factory()->count(2)->for($new)->create();
        Order::factory()->create(); // another borrower's order

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.books_count', 2)
            ->assertJsonPath('data.1.id', $old->id)
            ->assertJsonStructure(['data' => [['id', 'created_at', 'books_count', 'total_price', 'status', 'status_label', 'payment_status', 'payment_status_label']]]);
    }

    public function test_order_details_show_books_due_dates_address_and_returned_flag(): void
    {
        $user = $this->actingAsBorrower();
        $order = Order::factory()->for($user)->status(OrderStatus::Delivered)->create();
        $order->address()->create(['city' => 'حلب', 'area' => 'a', 'street' => 's', 'details' => 'd']);
        OrderBook::factory()->for($order)->create(['due_date' => '2027-01-10', 'returned_at' => '2027-01-05']);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.books.0.due_date', '2027-01-10')
            ->assertJsonPath('data.books.0.is_returned', true)
            ->assertJsonPath('data.books.0.returned_at', '2027-01-05')
            ->assertJsonPath('data.address.city', 'حلب')
            ->assertJsonPath('data.payment_method', 'cash_on_delivery');
    }

    public function test_another_borrowers_order_returns_404(): void
    {
        $this->actingAsBorrower();
        $order = Order::factory()->create();

        $this->getJson("/api/orders/{$order->id}")->assertNotFound();
    }

    public function test_no_orders_returns_a_message(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('message', __('messages.no_orders'));
    }

    public function test_borrower_cannot_change_an_orders_status(): void
    {
        $user = $this->actingAsBorrower();
        $order = Order::factory()->for($user)->create();

        $this->patchJson("/api/dashboard/orders/{$order->id}/status", ['status' => 'shipped'])->assertForbidden();
        $this->patchJson("/api/dashboard/orders/{$order->id}/payment-status", ['payment_status' => 'paid'])->assertForbidden();
        $this->patchJson("/api/orders/{$order->id}", ['status' => 'shipped'])->assertStatus(405);

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
    }
}
