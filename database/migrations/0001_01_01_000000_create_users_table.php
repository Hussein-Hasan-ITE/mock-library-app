<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // Both borrowers and the owner log in with a mobile number
            // (team decision), so there is no email column.
            $table->string('mobile', 10)->unique();
            $table->string('password');

            // 'borrower' (mobile app) or 'owner' (dashboard). See App\Enums\UserRole.
            $table->enum('role', ['borrower', 'owner'])->default('borrower');

            // The phone's Firebase Cloud Messaging token, sent by the app
            // after login, so reminders (US-14) can reach the phone.
            $table->string('fcm_token')->nullable();

            $table->rememberToken();
            $table->timestamps();
        });

        // Used only if SESSION_DRIVER=database. The API itself uses tokens.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
