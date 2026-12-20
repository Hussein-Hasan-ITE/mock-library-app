<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // The borrower who placed the order. restrictOnDelete keeps the
            // order history even if someone tries to delete the account.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();

            // Forward only: preparing -> shipped -> delivered (App\Enums\OrderStatus).
            $table->enum('status', ['preparing', 'shipped', 'delivered'])->default('preparing');
            // unpaid -> paid only (App\Enums\PaymentStatus). Cash on delivery.
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');

            // Sum of the books' prices at the moment of ordering (US-10).
            $table->decimal('total_price', 10, 2);

            // US-15: when the owner first opened this order's details.
            // NULL = still "new" and counted by the dashboard bell.
            $table->timestamp('seen_at')->nullable();

            // When the owner pressed "Shipped" / "Delivered".
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            // created_at is the "order date" used by the reports (US-19, US-20).
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
