<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-15: the owner's bell (count of new orders not opened yet).
 */
class OwnerBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_order_increases_the_count_and_opening_it_decreases_it(): void
    {
        // A borrower places an order through the API.
        $borrower = User::factory()->create(['name' => 'سامر']);
        $book = Book::factory()->create();
        $borrower->cartBooks()->attach($book);
        $this->actingAs($borrower)->postJson('/api/orders', [
            'address' => ['city' => 'c', 'area' => 'a', 'street' => 's', 'details' => 'd'],
            'books' => [['book_id' => $book->id, 'due_date' => now()->addDays(5)->toDateString()]],
        ])->assertCreated();
        $orderId = Order::first()->id;

        $this->actingAsOwner();

        $this->getJson('/api/dashboard/orders/unseen')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.borrower_name', 'سامر');

        // Opening the details marks it as seen.
        $this->getJson("/api/dashboard/orders/{$orderId}")->assertOk();

        $this->getJson('/api/dashboard/orders/unseen')->assertJsonPath('count', 0);
    }

    public function test_the_order_list_does_not_mark_orders_as_seen(): void
    {
        Order::factory()->count(2)->create();
        $this->actingAsOwner();

        $this->getJson('/api/dashboard/orders')->assertOk();

        $this->getJson('/api/dashboard/orders/unseen')->assertJsonPath('count', 2);
    }

    public function test_borrowers_cannot_see_the_bell(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/dashboard/orders/unseen')->assertForbidden();
    }
}
