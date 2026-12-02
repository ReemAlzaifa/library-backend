<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $borrower = User::where('role', 'borrower')->first();
        $b1 = Book::where('title', 'Clean Code')->first();
        $b2 = Book::where('title', '1984')->first();

        $order = Order::create([
            'user_id' => $borrower->id,
            'status' => 'preparing',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'address' => 'Damascus - Mazzeh',
            'latitude' => 33.5138,
            'longitude' => 36.2765,
            'total_price' => $b1->price + 2 * $b2->price,
        ]);

        $order->items()->create([
            'book_id' => $b1->id,
            'quantity' => 1,
            'unit_price' => $b1->price,
            'return_date' => now()->addDays(14)->toDateString(),
        ]);

        $order->items()->create([
            'book_id' => $b2->id,
            'quantity' => 2,
            'unit_price' => $b2->price,
            'return_date' => now()->addDays(20)->toDateString(),
        ]);
    }
}