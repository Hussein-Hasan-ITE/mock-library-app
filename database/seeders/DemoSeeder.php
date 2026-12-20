<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample data for trying the API locally (not part of any user story).
 * Demo borrower: 0911111111 / password123
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['mobile' => '0911111111'],
            ['name' => 'سامر', 'password' => 'password123'],
        );

        $books = [
            'روايات' => [
                ['name' => 'Harry Potter and the Philosopher\'s Stone', 'author' => 'J. K. Rowling', 'available_quantity' => 3, 'price' => 5000],
                ['name' => 'موسم الهجرة إلى الشمال', 'author' => 'الطيب صالح', 'available_quantity' => 2, 'price' => 4000],
                ['name' => 'Les Misérables', 'author' => 'Victor Hugo', 'available_quantity' => 0, 'price' => 6000],
            ],
            'علوم' => [
                ['name' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'available_quantity' => 1, 'price' => 7000],
                ['name' => 'Cosmos', 'author' => 'Carl Sagan', 'available_quantity' => 4, 'price' => 6500],
            ],
            'تاريخ' => [
                ['name' => 'مقدمة ابن خلدون', 'author' => 'ابن خلدون', 'available_quantity' => 2, 'price' => 8000],
            ],
            'أطفال' => [
                ['name' => 'The Little Prince', 'author' => 'Antoine de Saint-Exupéry', 'available_quantity' => 5, 'price' => 3000],
            ],
        ];

        foreach ($books as $categoryName => $list) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($list as $book) {
                Book::firstOrCreate(
                    ['name' => $book['name'], 'category_id' => $category->id],
                    $book + ['description' => 'وصف تجريبي للكتاب.'],
                );
            }
        }
    }
}
