<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->make('Library Owner', '0990000001', 'owner', 'owner@readrelay.test');
        $this->make('Ahmad', '0991234567', 'borrower', 'ahmad@readrelay.test');
    }

    private function make(string $name, string $phone, string $role, string $email): void
    {
        $user = new User([
            'name' => $name,
            'phone' => $phone,
            'password' => '123456',
            'locale' => 'ar',
        ]);
        $user->forceFill(['role' => $role, 'email' => $email, 'email_verified_at' => now()])->save();
    }
}