<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-04 (add book), US-06 (edit book), US-08 (search), US-09 (details).
 */
class BookTest extends TestCase
{
    use RefreshDatabase;

    private function validBook(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Cosmos',
            'category_id' => Category::factory()->create()->id,
            'author' => 'Carl Sagan',
            'available_quantity' => 3,
            'price' => 6500,
            'description' => 'About the universe.',
        ], $overrides);
    }

    // ---------- US-04 ----------

    public function test_owner_can_add_a_book_and_it_appears_under_its_category(): void
    {
        $this->actingAsOwner();
        $data = $this->validBook();

        $this->postJson('/api/books', $data)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Cosmos')
            ->assertJsonPath('data.available_quantity', 3);

        $this->getJson("/api/categories/{$data['category_id']}/books")->assertJsonFragment(['name' => 'Cosmos']);
    }

    public function test_all_six_fields_are_required(): void
    {
        $this->actingAsOwner();

        $this->postJson('/api/books', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category_id', 'author', 'available_quantity', 'price', 'description']);
    }

    public function test_quantity_must_be_at_least_1_and_price_above_0_when_adding(): void
    {
        $this->actingAsOwner();

        $this->postJson('/api/books', $this->validBook(['available_quantity' => 0, 'price' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['available_quantity', 'price']);
    }

    public function test_borrower_cannot_add_or_edit_books(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson('/api/books', $this->validBook())->assertForbidden();
        $this->putJson("/api/books/{$book->id}", ['name' => 'Hacked'])->assertForbidden();
    }

    // ---------- US-06 ----------

    public function test_owner_can_edit_any_field_and_quantity_may_be_zero(): void
    {
        $book = Book::factory()->create(['available_quantity' => 2]);
        $this->actingAsOwner();

        $this->putJson("/api/books/{$book->id}", ['name' => 'New name', 'available_quantity' => 0])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.available_quantity', 0)
            ->assertJsonPath('data.is_available', false);
    }

    public function test_edit_uses_the_same_rules(): void
    {
        $book = Book::factory()->create();
        $this->actingAsOwner();

        $this->putJson("/api/books/{$book->id}", ['name' => '', 'price' => -5, 'available_quantity' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'available_quantity']);
    }

    // ---------- US-08 ----------

    public function test_search_by_name_is_partial_and_case_insensitive(): void
    {
        Book::factory()->create(['name' => 'Harry Potter']);
        Book::factory()->create(['name' => 'Cosmos']);
        $this->actingAsBorrower();

        $this->getJson('/api/books?search=harry')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Harry Potter');
    }

    public function test_search_by_author(): void
    {
        Book::factory()->create(['name' => 'Cosmos', 'author' => 'Carl Sagan']);
        Book::factory()->create(['name' => 'Other', 'author' => 'Someone']);
        $this->actingAsBorrower();

        $this->getJson('/api/books?search=sagan&by=author')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Cosmos');
    }

    public function test_search_by_category(): void
    {
        $science = Category::factory()->create(['name' => 'Science']);
        Book::factory()->for($science)->create(['name' => 'Cosmos']);
        Book::factory()->create(['name' => 'Novel']);
        $this->actingAsOwner(); // the dashboard uses the same search

        $this->getJson('/api/books?search=scie&by=category')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Cosmos')
            ->assertJsonPath('data.0.category.name', 'Science');
    }

    public function test_search_with_no_results_returns_a_message(): void
    {
        Book::factory()->create(['name' => 'Cosmos']);
        $this->actingAsBorrower();

        $this->getJson('/api/books?search=zzz')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('message', __('messages.no_books_found'));
    }

    public function test_search_option_must_be_valid(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/books?search=x&by=price')->assertUnprocessable()->assertJsonValidationErrors('by');
    }

    // ---------- US-09 ----------

    public function test_borrower_sees_availability_and_favorite_flag_but_not_the_quantity(): void
    {
        $book = Book::factory()->create(['available_quantity' => 7]);
        $this->actingAsBorrower();

        $response = $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.is_favorite', false)
            ->assertJsonStructure(['data' => ['name', 'author', 'price', 'description', 'category' => ['id', 'name']]]);

        $this->assertArrayNotHasKey('available_quantity', $response->json('data'));
    }

    public function test_owner_sees_the_exact_quantity(): void
    {
        $book = Book::factory()->create(['available_quantity' => 7]);
        $this->actingAsOwner();

        $this->getJson("/api/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.available_quantity', 7)
            ->assertJsonMissingPath('data.is_favorite');
    }

    public function test_unknown_book_returns_404(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/books/999')->assertNotFound();
    }
}
