<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one book inside one order (and one borrowing in the reports).
        Schema::create('order_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();

            // US-06: "old orders keep the price they were ordered at", so the
            // price is copied here instead of being read from books later.
            $table->decimal('price', 10, 2);

            // The return date the borrower chose for this book (US-10).
            $table->date('due_date');

            // US-13: the actual return date. NULL = not returned yet.
            $table->date('returned_at')->nullable();

            $table->timestamps();

            // One copy of each book per order.
            $table->unique(['order_id', 'book_id']);
            $table->index('due_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_books');
    }
};
