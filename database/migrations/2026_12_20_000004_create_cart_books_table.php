<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The borrower's cart (US-10). One row = one book in one borrower's cart.
        // The cart lives on the server, so it survives closing the app.
        // Return dates are NOT stored here (team decision): the app keeps them
        // and sends them when the order is confirmed.
        Schema::create('cart_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // One copy of each book per cart.
            $table->unique(['user_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_books');
    }
};
