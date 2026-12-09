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

class TopBooksReportTest extends TestCase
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

    private function makeBook(string $title): Book
    {
        $category = Category::firstOrCreate(['name' => 'Test']);

        return Book::forceCreate([
            'category_id' => $category->id, 'title' => $title, 'author' => 'Author ' . $title,
            'description' => 'D', 'price' => 10, 'quantity' => 50,
        ]);
    }

    /** @param array<int, array{0: Book, 1: int}> $items */
    private function makeOrder(User $borrower, string $status, string $createdAt, array $items): Order
    {
        $order = Order::forceCreate([
            'user_id' => $borrower->id, 'status' => $status, 'payment_status' => 'unpaid',
            'payment_method' => 'cash', 'address' => 'X', 'latitude' => 1, 'longitude' => 1,
            'total_price' => 10, 'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);

        foreach ($items as [$book, $quantity]) {
            OrderItem::forceCreate([
                'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => $quantity,
                'unit_price' => 10, 'return_date' => '2027-01-01',
            ]);
        }

        return $order;
    }

    public function test_top_books_ranks_by_quantity_in_range(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $a = $this->makeBook('A');
        $b = $this->makeBook('B');
        $this->makeOrder($borrower, 'preparing', '2026-12-01 09:00:00', [[$a, 3], [$b, 1]]);
        $this->makeOrder($borrower, 'received', '2026-12-02 09:00:00', [[$a, 2]]);
        $this->makeOrder($borrower, 'sent', '2026-11-30 23:00:00', [[$b, 10]]);

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/top-books?from=2026-12-01&to=2026-12-03')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.from', '2026-12-01')
            ->assertJsonPath('data.to', '2026-12-03')
            ->assertJsonPath('data.limit', 10)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.book_id', $a->id)
            ->assertJsonPath('data.items.0.title', 'A')
            ->assertJsonPath('data.items.0.author', 'Author A')
            ->assertJsonPath('data.items.0.total_quantity', 5)
            ->assertJsonPath('data.items.0.orders_count', 2)
            ->assertJsonPath('data.items.1.book_id', $b->id)
            ->assertJsonPath('data.items.1.total_quantity', 1)
            ->assertJsonPath('data.items.1.orders_count', 1);
    }

    public function test_top_books_breaks_ties_by_lowest_book_id(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $first = $this->makeBook('First');
        $second = $this->makeBook('Second');
        $this->makeOrder($borrower, 'preparing', '2026-12-01 09:00:00', [[$second, 2], [$first, 2]]);

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/top-books?from=2026-12-01&to=2026-12-01')
            ->assertOk()
            ->assertJsonPath('data.items.0.book_id', $first->id)
            ->assertJsonPath('data.items.1.book_id', $second->id);
    }

    public function test_top_books_respects_limit(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $this->makeOrder($borrower, 'preparing', '2026-12-01 09:00:00', [
            [$this->makeBook('A'), 3], [$this->makeBook('B'), 2], [$this->makeBook('C'), 1],
        ]);

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/top-books?from=2026-12-01&to=2026-12-01&limit=2')
            ->assertOk()
            ->assertJsonPath('data.limit', 2)
            ->assertJsonCount(2, 'data.items');
    }

    public function test_top_books_is_owner_only(): void
    {
        $borrower = $this->makeUser('borrower', '0991111111');

        Sanctum::actingAs($borrower);
        $this->getJson('/api/v1/reports/top-books')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_top_books_rejects_invalid_limit_and_range(): void
    {
        $owner = $this->makeUser('owner', '0990000001');

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/reports/top-books?limit=0')->assertStatus(422)->assertJsonPath('success', false);
        $this->getJson('/api/v1/reports/top-books?limit=51')->assertStatus(422);
        $this->getJson('/api/v1/reports/top-books?limit=abc')->assertStatus(422);
        $this->getJson('/api/v1/reports/top-books?from=2026-12-03&to=2026-12-01')->assertStatus(422);
    }
}