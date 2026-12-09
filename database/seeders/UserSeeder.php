<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Library Owner',
            'phone' => '0990000001',
            'password' => '123456',
            'role' => 'owner',
            'locale' => 'ar',
        ]);

        User::create([
            'name' => 'Ahmad',
            'phone' => '0991234567',
            'password' => '123456',
            'role' => 'borrower',
            'locale' => 'ar',
        ]);
    }
}