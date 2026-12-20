<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-16 (add/remove favorite) and US-17 (favorites page).
 */
class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_tap_adds_second_tap_removes(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson("/api/favorites/{$book->id}")->assertCreated()->assertJsonPath('is_favorite', true);
        $this->getJson("/api/books/{$book->id}")->assertJsonPath('data.is_favorite', true);

        $this->deleteJson("/api/favorites/{$book->id}")->assertOk()->assertJsonPath('is_favorite', false);
        $this->getJson("/api/books/{$book->id}")->assertJsonPath('data.is_favorite', false);
    }

    public function test_adding_twice_does_not_duplicate(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson("/api/favorites/{$book->id}");
        $this->postJson("/api/favorites/{$book->id}");

        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_unavailable_books_can_be_favorited_and_update_automatically(): void
    {
        $book = Book::factory()->unavailable()->create();
        $this->actingAsBorrower();

        $this->postJson("/api/favorites/{$book->id}")->assertCreated();
        $this->getJson('/api/favorites')->assertJsonPath('data.0.is_available', false);

        $book->update(['available_quantity' => 2]); // back in stock
        $this->getJson('/api/favorites')->assertJsonPath('data.0.is_available', true);
    }

    public function test_favorites_page_is_newest_first_and_per_account(): void
    {
        $first = Book::factory()->create();
        $second = Book::factory()->create();
        User::factory()->create()->favoriteBooks()->attach(Book::factory()->create()); // someone else's
        $this->actingAsBorrower();

        $this->postJson("/api/favorites/{$first->id}");
        $this->travel(1)->minutes();
        $this->postJson("/api/favorites/{$second->id}");

        $this->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonPath('data.0.is_favorite', true);
    }

    public function test_empty_favorites_returns_a_message(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('message', __('messages.no_favorites'));
    }

    public function test_owner_has_no_favorites(): void
    {
        $book = Book::factory()->create();
        $this->actingAsOwner();

        $this->postJson("/api/favorites/{$book->id}")->assertForbidden();
    }
}
