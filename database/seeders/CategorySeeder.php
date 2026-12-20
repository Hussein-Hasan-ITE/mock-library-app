<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * US-05: the default categories that exist from the very first run.
 * Category names are not translated (US-18), so they are stored in Arabic.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['روايات', 'علوم', 'تاريخ', 'أطفال'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
