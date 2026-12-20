<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            // Each book has exactly one category. restrictOnDelete: a category
            // that still has books can't be deleted by accident.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('author');
            // Copies on the shelf right now. Never negative (see the CHECK below).
            $table->unsignedInteger('available_quantity');
            // A fixed borrowing fee for the whole period (not per day).
            $table->decimal('price', 10, 2);
            $table->text('description');
            $table->timestamps();

            $table->index('name');
            $table->index('author');
        });

        // CHECK constraints are a last line of defence (the Form Requests
        // already validate these). The syntax below is MySQL/MariaDB only, so
        // it is skipped on SQLite, which the tests use.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE books ADD CONSTRAINT books_price_positive CHECK (price > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
