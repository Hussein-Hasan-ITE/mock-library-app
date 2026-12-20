<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-05 (add category) and US-07 (browse by category).
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_categories_exist_after_seeding(): void
    {
        $this->seed();
        $this->actingAsBorrower();

        $names = collect($this->getJson('/api/categories')->assertOk()->json('data'))->pluck('name');

        foreach (['روايات', 'علوم', 'تاريخ', 'أطفال'] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_owner_can_add_a_category_and_it_appears_immediately(): void
    {
        $this->actingAsOwner();

        $this->postJson('/api/categories', ['name' => 'فلسفة'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'فلسفة');

        $this->getJson('/api/categories')->assertJsonFragment(['name' => 'فلسفة']);
    }

    public function test_category_names_are_unique(): void
    {
        Category::factory()->create(['name' => 'فلسفة']);
        $this->actingAsOwner();

        $this->postJson('/api/categories', ['name' => ' فلسفة '])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', __('messages.category_exists'));
    }

    public function test_borrower_cannot_add_a_category(): void
    {
        $this->actingAsBorrower();

        $this->postJson('/api/categories', ['name' => 'فلسفة'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'فلسفة']);
    }

    public function test_browsing_a_category_shows_its_books_including_unavailable_ones(): void
    {
        $category = Category::factory()->create();
        Book::factory()->for($category)->create(['name' => 'A book', 'available_quantity' => 2]);
        Book::factory()->for($category)->unavailable()->create(['name' => 'B book']);
        Book::factory()->create(['name' => 'Other category']);
        $this->actingAsBorrower();

        $response = $this->getJson("/api/categories/{$category->id}/books")->assertOk();

        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'A book')
            ->assertJsonPath('data.0.is_available', true)
            ->assertJsonPath('data.1.is_available', false)
            ->assertJsonPath('data.1.availability_label', __('messages.unavailable'));

        // The borrower sees available/unavailable only, not the number.
        $this->assertArrayNotHasKey('available_quantity', $response->json('data.0'));
    }

    public function test_an_empty_category_returns_a_message(): void
    {
        $category = Category::factory()->create();
        $this->actingAsBorrower();

        $this->getJson("/api/categories/{$category->id}/books")
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('message', __('messages.category_empty'));
    }

    public function test_unknown_category_returns_404(): void
    {
        $this->actingAsBorrower();

        $this->getJson('/api/categories/999/books')
            ->assertNotFound()
            ->assertExactJson(['message' => __('messages.not_found')]);
    }
}
