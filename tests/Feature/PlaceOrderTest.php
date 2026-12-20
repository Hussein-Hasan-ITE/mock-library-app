<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-10 (second half): confirming the cart as an order.
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private array $address = ['city' => 'دمشق', 'area' => 'المزة', 'street' => 'شارع الجلاء', 'details' => 'بناء 5، الطابق 2'];

    private function borrowerWithCart(Book ...$books): User
    {
        $user = $this->actingAsBorrower();
        $user->cartBooks()->attach(collect($books)->pluck('id'));

        return $user;
    }

    private function orderBody(array $books, ?array $address = null): array
    {
        return [
            'address' => $address ?? $this->address,
            'books' => collect($books)->map(fn (Book $b) => [
                'book_id' => $b->id,
                'due_date' => now()->addDays(10)->toDateString(),
            ])->all(),
        ];
    }

    public function test_borrower_places_an_order_from_the_cart(): void
    {
        $a = Book::factory()->create(['price' => 5000, 'available_quantity' => 2]);
        $b = Book::factory()->create(['price' => 3000, 'available_quantity' => 1]);
        $user = $this->borrowerWithCart($a, $b);

        $response = $this->postJson('/api/orders', $this->orderBody([$a, $b]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.status_label', 'قيد التحضير')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.payment_method', 'cash_on_delivery')
            ->assertJsonPath('data.total_price', '8000.00')
            ->assertJsonPath('data.address.city', 'دمشق')
            ->assertJsonCount(2, 'data.books');

        $orderId = $response->json('data.id');
        $this->assertDatabaseHas('order_books', ['order_id' => $orderId, 'book_id' => $a->id, 'price' => 5000]);
        $this->assertDatabaseHas('addresses', ['order_id' => $orderId, 'street' => 'شارع الجلاء']);

        // The cart is emptied, and quantities don't change until "Shipped".
        $this->assertSame(0, $user->cartBooks()->count());
        $this->assertSame(2, $a->fresh()->available_quantity);
    }

    public function test_an_unavailable_book_makes_the_order_fail_with_its_name(): void
    {
        $ok = Book::factory()->create();
        $gone = Book::factory()->create(['name' => 'Cosmos']);
        $this->borrowerWithCart($ok, $gone);
        $gone->update(['available_quantity' => 0]); // ran out while in the cart

        $this->postJson('/api/orders', $this->orderBody([$ok, $gone]))
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.books_unavailable', ['books' => 'Cosmos']));

        // Nothing was saved (transaction) and the cart is untouched.
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_books', 0);
        $this->assertDatabaseCount('cart_books', 2);
    }

    public function test_address_has_four_required_fields(): void
    {
        $book = Book::factory()->create();
        $this->borrowerWithCart($book);

        $this->postJson('/api/orders', $this->orderBody([$book], ['city' => '', 'area' => '', 'street' => '', 'details' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['address.city', 'address.area', 'address.street', 'address.details']);
    }

    public function test_due_date_must_be_between_tomorrow_and_30_days(): void
    {
        $book = Book::factory()->create();
        $this->borrowerWithCart($book);

        foreach ([now()->toDateString(), now()->addDays(31)->toDateString()] as $date) {
            $this->postJson('/api/orders', [
                'address' => $this->address,
                'books' => [['book_id' => $book->id, 'due_date' => $date]],
            ])->assertUnprocessable()->assertJsonValidationErrors('books.0.due_date');
        }

        // The edges are allowed: tomorrow, and exactly 30 days from today.
        foreach ([now()->addDay()->toDateString(), now()->addDays(30)->toDateString()] as $date) {
            $book = Book::factory()->create();
            auth()->user()->cartBooks()->sync([$book->id]);
            $this->postJson('/api/orders', [
                'address' => $this->address,
                'books' => [['book_id' => $book->id, 'due_date' => $date]],
            ])->assertCreated();
        }
    }

    public function test_every_cart_book_needs_a_due_date(): void
    {
        $a = Book::factory()->create();
        $b = Book::factory()->create();
        $this->borrowerWithCart($a, $b);

        $this->postJson('/api/orders', $this->orderBody([$a]))
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.cart_mismatch'));
    }

    public function test_one_copy_of_each_book_per_order(): void
    {
        $book = Book::factory()->create();
        $this->borrowerWithCart($book);

        $this->postJson('/api/orders', $this->orderBody([$book, $book]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('books.0.book_id');
    }

    public function test_empty_cart_cannot_be_ordered(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson('/api/orders', $this->orderBody([$book]))
            ->assertUnprocessable()
            ->assertJsonPath('message', __('messages.cart_empty'));
    }

    public function test_owner_cannot_place_orders(): void
    {
        $this->actingAsOwner();

        $this->postJson('/api/orders', [])->assertForbidden();
    }
}
