<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // US-14: "the same reminder is never sent twice, even if the job runs
        // twice in a day". Every reminder sent is written here first; the
        // unique key makes a second insert for the same book + reminder fail,
        // so a duplicate can't slip through.
        Schema::create('sent_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_book_id')->constrained()->cascadeOnDelete();
            // 3, 1 or 0 (= on the due date). See config/library.php.
            $table->unsignedTinyInteger('days_before');
            $table->timestamps();

            $table->unique(['order_book_id', 'days_before']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_reminders');
    }
};
