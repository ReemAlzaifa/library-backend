<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $cat = Category::pluck('id', 'name');

        $books = [
            ['Programming', 'Clean Code', 'Robert C. Martin', 15.50, 4],
            ['Programming', 'The Pragmatic Programmer', 'Andrew Hunt', 18.00, 6],
            ['Programming', 'Design Patterns', 'Erich Gamma', 22.75, 3],
            ['Science', 'A Brief History of Time', 'Stephen Hawking', 12.00, 10],
            ['Science', 'Cosmos', 'Carl Sagan', 14.25, 5],
            ['Science', 'The Selfish Gene', 'Richard Dawkins', 11.50, 0],
            ['Literature', '1984', 'George Orwell', 9.99, 12],
            ['Literature', 'Animal Farm', 'George Orwell', 7.50, 8],
            ['Literature', 'The Alchemist', 'Paulo Coelho', 8.75, 7],
            ['History', 'Sapiens', 'Yuval Noah Harari', 16.00, 9],
            ['History', 'Guns, Germs, and Steel', 'Jared Diamond', 17.25, 2],
            ['History', 'The Silk Roads', 'Peter Frankopan', 19.90, 4],
            ['Business', 'The Lean Startup', 'Eric Ries', 13.00, 6],
            ['Business', 'Zero to One', 'Peter Thiel', 12.50, 1],
            ['Business', 'Good to Great', 'Jim Collins', 14.00, 5],
        ];

        foreach ($books as [$category, $title, $author, $price, $quantity]) {
            Book::create([
                'category_id' => $cat[$category],
                'title' => $title,
                'author' => $author,
                'description' => "$title by $author.",
                'price' => $price,
                'quantity' => $quantity,
            ]);
        }
    }
}