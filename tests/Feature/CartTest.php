<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-10 (first half): the cart.
 */
class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_adds_books_and_sees_the_total(): void
    {
        $a = Book::factory()->create(['price' => 5000]);
        $b = Book::factory()->create(['price' => 2500.50]);
        $this->actingAsBorrower();

        $this->postJson('/api/cart', ['book_id' => $a->id])->assertCreated();
        $this->postJson('/api/cart', ['book_id' => $b->id])->assertCreated();

        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total_price', '7500.50');
    }

    public function test_one_copy_of_each_book_per_cart(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson('/api/cart', ['book_id' => $book->id])->assertCreated();
        $this->postJson('/api/cart', ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.already_in_cart'));

        $this->assertDatabaseCount('cart_books', 1);
    }

    public function test_unavailable_book_cannot_be_added(): void
    {
        $book = Book::factory()->unavailable()->create();
        $this->actingAsBorrower();

        $this->postJson('/api/cart', ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.book_unavailable_for_cart'));
    }

    public function test_borrower_removes_a_book_from_the_cart(): void
    {
        $book = Book::factory()->create();
        $user = $this->actingAsBorrower();
        $user->cartBooks()->attach($book);

        $this->deleteJson("/api/cart/{$book->id}")->assertOk();
        $this->deleteJson("/api/cart/{$book->id}")->assertNotFound();
        $this->assertDatabaseCount('cart_books', 0);
    }

    public function test_the_cart_is_kept_on_the_server_and_is_private(): void
    {
        $book = Book::factory()->create();
        User::factory()->create()->cartBooks()->attach($book); // someone else's cart
        $this->actingAsBorrower();

        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('message', __('messages.cart_empty'));
    }
}
