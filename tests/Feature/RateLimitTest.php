<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RateLimitTest extends TestCase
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

    private function makeBook(int $quantity): Book
    {
        $category = Category::forceCreate(['name' => 'Test']);

        return Book::forceCreate([
            'category_id' => $category->id,
            'title' => 'Test Book',
            'author' => 'Test Author',
            'description' => 'Test description',
            'price' => 10.00,
            'quantity' => $quantity,
        ]);
    }

    private function orderPayload(Book $book): array
    {
        return [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'cash',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 1,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ];
    }

    private function registerPayload(int $i): array
    {
        return [
            'name' => 'User ' . $i,
            'phone' => '09877' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
            'email' => 'user' . $i . '@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ];
    }

    public function test_register_is_throttled_after_ten_requests(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/v1/auth/register', $this->registerPayload($i))
                ->assertStatus(201);
        }

        $this->postJson('/api/v1/auth/register', $this->registerPayload(11))
            ->assertStatus(429);
    }

    public function test_order_creation_is_throttled_per_user(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook(100);

        Sanctum::actingAs($borrower);

        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/v1/orders', $this->orderPayload($book))
                ->assertStatus(201);
        }

        $this->postJson('/api/v1/orders', $this->orderPayload($book))
            ->assertStatus(429);
    }

    public function test_order_throttle_is_not_shared_between_users(): void
    {
        $first = $this->makeUser('borrower', '0991234567');
        $second = $this->makeUser('borrower', '0991234568');
        $book = $this->makeBook(100);

        Sanctum::actingAs($first);
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/v1/orders', $this->orderPayload($book))
                ->assertStatus(201);
        }
        $this->postJson('/api/v1/orders', $this->orderPayload($book))
            ->assertStatus(429);

        Sanctum::actingAs($second);
        $this->postJson('/api/v1/orders', $this->orderPayload($book))
            ->assertStatus(201);
    }
}