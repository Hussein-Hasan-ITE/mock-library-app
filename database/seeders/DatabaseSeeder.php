<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Runs all seeders: php artisan db:seed
 *
 * Every seeder here is safe to run many times (it never creates
 * duplicates), because the Docker container runs it on every start.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OwnerSeeder::class,     // US-03: the single owner account
            CategorySeeder::class,  // US-05: default categories
        ]);

        // Sample books and a sample borrower make the API easy to try in
        // Postman. Only for local development, never in production.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
