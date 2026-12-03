<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // الـ Seeders فيها حسابات معروفة وكلمة مرور تجريبية، فممنوعة بالإنتاج
        if (app()->environment('production')) {
            throw new \RuntimeException('Database seeders must not run in production.');
        }

        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            BookSeeder::class,
            OrderSeeder::class,
        ]);
    }
}