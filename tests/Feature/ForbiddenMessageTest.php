<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ForbiddenMessageTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $phone): User
    {
        $user = (new User)->forceFill([
            'name' => ucfirst($role) . ' ' . $phone,
            'phone' => $phone,
            'password' => '123456',
            'role' => $role,
            'locale' => 'en',
        ]);
        $user->save();

        return $user;
    }

    public function test_every_403_uses_the_same_forbidden_message(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $category = Category::forceCreate(['name' => 'Test']);
        $book = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Test Book', 'author' => 'A',
            'description' => 'D', 'price' => 10, 'quantity' => 5,
        ]);

        Sanctum::actingAs($borrower);

        // 403 from the role middleware
        $this->getJson('/api/v1/reports/summary')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Forbidden');

        // 403 from the role middleware on the status route (only the owner changes order status)
        $orderId = $this->postJson('/api/v1/orders', [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'cash',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 1,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ])->assertStatus(201)->json('data.id');

        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Forbidden');
    }
}