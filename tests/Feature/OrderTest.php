<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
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

    private function payload(Book $book, int $quantity): array
    {
        return [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'cash',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => $quantity,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ];
    }

    public function test_stock_is_deducted_once_when_order_is_sent(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook(5);

        Sanctum::actingAs($borrower);
        $orderId = $this->postJson('/api/v1/orders', $this->payload($book, 2))
            ->assertStatus(201)
            ->json('data.id');

        // الإنشاء ما بيخصم
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 5]);

        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])
            ->assertOk()
            ->assertJsonPath('data.status', 'sent');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);

        // تكرار sent ممنوع وما بيخصم مرة تانية
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])
            ->assertStatus(422);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);
    }

    public function test_order_with_quantity_above_stock_fails(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook(1);

        Sanctum::actingAs($borrower);
        $response = $this->postJson('/api/v1/orders', $this->payload($book, 5));
        $response->assertStatus(422);
        $this->assertArrayHasKey('items.0.quantity', $response->json('errors'));

        $this->assertSame(0, Order::count());
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 1]);
    }

    public function test_borrower_cannot_change_another_borrowers_order(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrowerA = $this->makeUser('borrower', '0991234567');
        $borrowerB = $this->makeUser('borrower', '0997654321');
        $book = $this->makeBook(5);

        Sanctum::actingAs($borrowerA);
        $orderId = $this->postJson('/api/v1/orders', $this->payload($book, 1))
            ->assertStatus(201)
            ->json('data.id');

        // owner moves it to sent first, so the 403 below comes from the role, not from the order status
        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])->assertOk();

        Sanctum::actingAs($borrowerB);
        $response = $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'received']);

        $response->assertStatus(403);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'sent']);
    }

    public function test_borrower_cannot_change_status_of_own_order(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook(5);

        Sanctum::actingAs($borrower);
        $orderId = $this->postJson('/api/v1/orders', $this->payload($book, 1))
            ->assertStatus(201)
            ->json('data.id');

        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])->assertOk();

        Sanctum::actingAs($borrower);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'received'])
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Forbidden');

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'sent']);
    }

    public function test_owner_can_move_order_from_sent_to_received(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook(5);

        Sanctum::actingAs($borrower);
        $orderId = $this->postJson('/api/v1/orders', $this->payload($book, 1))
            ->assertStatus(201)
            ->json('data.id');

        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'sent'])->assertOk();
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'received'])
            ->assertOk()
            ->assertJsonPath('data.status', 'received');

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'received']);
    }
}