<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderBook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderBook>
 */
class OrderBookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'price' => 5000,
            'due_date' => now()->addDays(10)->toDateString(),
        ];
    }
}
