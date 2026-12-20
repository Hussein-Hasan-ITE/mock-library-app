<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * US-14: daily return reminders + the in-app notifications page.
 */
class ReturnRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function borrowedBook(User $user, int $dueInDays, OrderStatus $status = OrderStatus::Delivered, ?string $returnedAt = null): OrderBook
    {
        $order = Order::factory()->for($user)->status($status)->create();

        return OrderBook::factory()->for($order)->for(Book::factory()->create(['name' => 'Cosmos']))->create([
            'due_date' => today()->addDays($dueInDays)->toDateString(),
            'returned_at' => $returnedAt,
        ]);
    }

    public function test_reminders_are_sent_3_days_before_1_day_before_and_on_the_due_date(): void
    {
        $user = User::factory()->create();
        $this->borrowedBook($user, 3);
        $this->borrowedBook($user, 1);
        $this->borrowedBook($user, 0);
        $this->borrowedBook($user, 2); // no reminder on day 2

        $this->artisan('library:send-return-reminders')->assertSuccessful();

        $this->assertSame(3, $user->notifications()->count());
        $this->assertDatabaseCount('sent_reminders', 3);
    }

    public function test_the_text_contains_the_book_name_and_time_left(): void
    {
        $user = User::factory()->create();
        $orderBook = $this->borrowedBook($user, 3);

        $this->artisan('library:send-return-reminders');

        $data = $user->notifications()->first()->data;
        $this->assertStringContainsString('Cosmos', $data['body']);
        $this->assertStringContainsString('3 أيام', $data['body']);
        $this->assertSame($orderBook->order_id, $data['order_id']);
    }

    public function test_the_same_reminder_is_never_sent_twice(): void
    {
        $user = User::factory()->create();
        $this->borrowedBook($user, 3);

        $this->artisan('library:send-return-reminders');
        $this->artisan('library:send-return-reminders'); // the job runs twice in one day

        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_no_reminders_for_returned_books_or_orders_not_delivered(): void
    {
        $user = User::factory()->create();
        $this->borrowedBook($user, 1, OrderStatus::Delivered, returnedAt: today()->toDateString());
        $this->borrowedBook($user, 1, OrderStatus::Shipped);
        $this->borrowedBook($user, 1, OrderStatus::Preparing);

        $this->artisan('library:send-return-reminders');

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_without_firebase_credentials_the_push_is_logged_instead_of_crashing(): void
    {
        Log::spy();
        $user = User::factory()->create(['fcm_token' => 'device-token-123']);
        $this->borrowedBook($user, 1);

        $this->artisan('library:send-return-reminders')->assertSuccessful();

        Log::shouldHaveReceived('info')->withArgs(fn ($message) => str_contains($message, 'Firebase is not configured'))->once();
        $this->assertSame(1, $user->notifications()->count()); // still saved for the app
    }

    public function test_the_job_is_scheduled_every_morning(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('library:send-return-reminders')
            ->assertSuccessful();
    }

    public function test_notifications_page_newest_first_with_unread_count(): void
    {
        $user = User::factory()->create();
        $this->borrowedBook($user, 3);
        $this->artisan('library:send-return-reminders');
        $this->travel(2)->days();
        $this->artisan('library:send-return-reminders'); // two days later: the "1 day" reminder
        $this->travelBack();

        $this->actingAs($user);
        $response = $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonStructure(['data' => [['id', 'title', 'body', 'order_id', 'is_read', 'created_at']]]);
        $this->assertStringContainsString('يوم واحد', $response->json('data.0.body')); // newest first

        $this->getJson('/api/notifications/unread-count')->assertExactJson(['unread_count' => 2]);

        $this->postJson('/api/notifications/'.$response->json('data.0.id').'/read')->assertOk();
        $this->getJson('/api/notifications/unread-count')->assertExactJson(['unread_count' => 1]);

        $this->postJson('/api/notifications/read-all')->assertOk();
        $this->getJson('/api/notifications/unread-count')->assertExactJson(['unread_count' => 0]);
    }

    public function test_a_borrower_cannot_read_someone_elses_notification(): void
    {
        $other = User::factory()->create();
        $this->borrowedBook($other, 3);
        $this->artisan('library:send-return-reminders');

        $this->actingAsBorrower();
        $this->postJson('/api/notifications/'.$other->notifications()->first()->id.'/read')->assertNotFound();
    }

    public function test_the_app_can_save_its_device_token(): void
    {
        $user = $this->actingAsBorrower();

        $this->putJson('/api/device-token', ['fcm_token' => 'abc123'])->assertOk();

        $this->assertSame('abc123', $user->fresh()->fcm_token);
    }
}
