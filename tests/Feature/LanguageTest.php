<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-18 (app language). Switching languages is done in the mobile app; the
 * server's part is: messages are Arabic by default, and statuses are sent
 * both as fixed codes (that the app translates) and as Arabic labels.
 */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_messages_are_arabic_by_default(): void
    {
        $this->assertSame('ar', app()->getLocale());

        $this->getJson('/api/books')->assertExactJson(['message' => 'يجب تسجيل الدخول أولًا.']);
    }

    public function test_statuses_come_as_codes_and_arabic_labels(): void
    {
        $user = $this->actingAsBorrower();
        Order::factory()->for($user)->create();

        $this->getJson('/api/orders')
            ->assertJsonPath('data.0.status', 'preparing')
            ->assertJsonPath('data.0.status_label', 'قيد التحضير')
            ->assertJsonPath('data.0.payment_status', 'unpaid')
            ->assertJsonPath('data.0.payment_status_label', 'غير مدفوع');
    }
}
