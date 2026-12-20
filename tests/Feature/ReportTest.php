<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportTest extends TestCase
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

    private function makeOrder(User $borrower, string $status, string $createdAt, array $quantities): Order
    {
        $category = Category::firstOrCreate(['name' => 'Test']);
        $order = Order::forceCreate([
            'user_id' => $borrower->id, 'status' => $status, 'payment_status' => 'unpaid',
            'payment_method' => 'cash', 'address' => 'X', 'latitude' => 1, 'longitude' => 1,
            'total_price' => 10, 'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);

        foreach ($quantities as $i => $quantity) {
            $book = Book::forceCreate([
                'category_id' => $category->id, 'title' => "Book {$order->id}-{$i}", 'author' => 'A',
                'description' => 'D', 'price' => 10, 'quantity' => 50,
            ]);
            OrderItem::forceCreate([
                'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => $quantity,
                'unit_price' => 10, 'return_date' => '2027-01-01',
            ]);
        }

        return $order;
    }

    public function test_summary_counts_orders_and_quantities_in_range(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $this->makeOrder($borrower, 'preparing', '2026-12-01 09:00:00', [1, 2]);
        $this->makeOrder($borrower, 'received', '2026-12-02 09:00:00', [1]);
        $this->makeOrder($borrower, 'sent', '2026-11-30 23:00:00', [5]);

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/summary?from=2026-12-01&to=2026-12-03')
            ->assertOk()
            ->assertJsonPath('data.from', '2026-12-01')
            ->assertJsonPath('data.to', '2026-12-03')
            ->assertJsonPath('data.total_orders', 2)
            ->assertJsonPath('data.total_borrowed_books', 4)
            ->assertJsonPath('data.orders_by_status.preparing', 1)
            ->assertJsonPath('data.orders_by_status.sent', 0)
            ->assertJsonPath('data.orders_by_status.received', 1)
            ->assertJsonPath('data.orders_by_status.returned', 0)
            ->assertJsonCount(3, 'data.daily')
            ->assertJsonPath('data.daily.0.orders', 1)
            ->assertJsonPath('data.daily.0.books', 3)
            ->assertJsonPath('data.daily.1.orders', 1)
            ->assertJsonPath('data.daily.1.books', 1)
            ->assertJsonPath('data.daily.2.orders', 0)
            ->assertJsonPath('data.daily.2.books', 0);
    }

    public function test_summary_includes_empty_days_and_all_statuses(): void
    {
        $owner = $this->makeUser('owner', '0990000001');

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/summary?from=2026-11-01&to=2026-11-03')
            ->assertOk()
            ->assertJsonPath('data.total_orders', 0)
            ->assertJsonPath('data.total_borrowed_books', 0)
            ->assertJsonPath('data.orders_by_status.preparing', 0)
            ->assertJsonPath('data.orders_by_status.sent', 0)
            ->assertJsonPath('data.orders_by_status.received', 0)
            ->assertJsonPath('data.orders_by_status.returned', 0)
            ->assertJsonCount(3, 'data.daily');
    }

    public function test_summary_is_owner_only(): void
    {
        $borrower = $this->makeUser('borrower', '0991111111');

        Sanctum::actingAs($borrower);
        $this->getJson('/api/v1/reports/summary')->assertStatus(403);
    }

    public function test_summary_rejects_invalid_ranges(): void
    {
        $owner = $this->makeUser('owner', '0990000001');

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/summary?from=2026-12-03&to=2026-12-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to']);
        $this->getJson('/api/v1/reports/summary?from=2025-01-01&to=2026-12-03')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to']);
        $this->getJson('/api/v1/reports/summary?from=03-12-2026')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['from']);
    }
}