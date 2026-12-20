<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderReturnTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $borrower;
    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->makeUser('owner', '0990000001');
        $this->borrower = $this->makeUser('borrower', '0991234567');
        $this->book = Book::forceCreate([
            'category_id' => Category::forceCreate(['name' => 'Test'])->id,
            'title' => 'Test Book',
            'author' => 'Test Author',
            'description' => 'Test description',
            'price' => 10.00,
            'quantity' => 5,
        ]);
    }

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

    private function createOrder(int $quantity = 2): int
    {
        Sanctum::actingAs($this->borrower);

        return $this->postJson('/api/v1/orders', [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'cash',
            'items' => [[
                'book_id' => $this->book->id,
                'quantity' => $quantity,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ])->assertStatus(201)->json('data.id');
    }

    private function setStatus(int $orderId, string $status)
    {
        Sanctum::actingAs($this->owner);

        return $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => $status]);
    }

    private function stock(): int
    {
        return (int) $this->book->fresh()->quantity;
    }

    private function makeOrderDirect(string $status, int $quantity, string $returnDate): Order
    {
        $order = Order::forceCreate([
            'user_id' => $this->borrower->id,
            'status' => $status, 'payment_status' => 'unpaid', 'payment_method' => 'cash',
            'address' => 'X', 'latitude' => 1, 'longitude' => 1, 'total_price' => 10 * $quantity,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $this->book->id, 'quantity' => $quantity,
            'unit_price' => 10, 'return_date' => $returnDate,
        ]);

        return $order;
    }

    public function test_returning_an_order_restores_stock(): void
    {
        $orderId = $this->createOrder(2);

        $this->setStatus($orderId, 'sent')->assertOk();
        $this->assertSame(3, $this->stock());

        $this->setStatus($orderId, 'received')->assertOk();
        $this->assertSame(3, $this->stock());

        $this->setStatus($orderId, 'returned')
            ->assertOk()
            ->assertJsonPath('data.status', 'returned');
        $this->assertSame(5, $this->stock());
    }

    public function test_returned_is_final_and_stock_is_restored_only_once(): void
    {
        $orderId = $this->createOrder(2);
        $this->setStatus($orderId, 'sent')->assertOk();
        $this->setStatus($orderId, 'received')->assertOk();
        $this->setStatus($orderId, 'returned')->assertOk();

        $this->setStatus($orderId, 'returned')->assertStatus(422);
        $this->setStatus($orderId, 'received')->assertStatus(422);

        $this->assertSame(5, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'returned']);
    }

    public function test_order_must_be_received_before_it_can_be_returned(): void
    {
        $orderId = $this->createOrder(2);
        $this->setStatus($orderId, 'sent')->assertOk();

        $this->setStatus($orderId, 'returned')->assertStatus(422);

        $this->assertSame(3, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'sent']);
    }

    public function test_borrower_cannot_mark_order_as_returned(): void
    {
        $orderId = $this->createOrder(2);
        $this->setStatus($orderId, 'sent')->assertOk();
        $this->setStatus($orderId, 'received')->assertOk();

        Sanctum::actingAs($this->borrower);
        $this->patchJson("/api/v1/orders/{$orderId}/status", ['status' => 'returned'])
            ->assertStatus(403);

        $this->assertSame(3, $this->stock());
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'received']);
    }

    public function test_returned_order_gets_no_return_reminder(): void
    {
        $overdue = now()->subDays(3)->format('Y-m-d');
        $returned = $this->makeOrderDirect('returned', 1, $overdue);
        $received = $this->makeOrderDirect('received', 1, $overdue);

        $this->artisan('reminders:send-returns')->assertSuccessful();

        $this->assertSame(1, Notification::where('type', 'return_reminder')->count());
        $this->assertNull(OrderItem::where('order_id', $returned->id)->first()->reminder_sent_at);
        $this->assertNotNull(OrderItem::where('order_id', $received->id)->first()->reminder_sent_at);
    }

    public function test_report_counts_returned_orders(): void
    {
        $this->makeOrderDirect('returned', 1, now()->addDays(10)->format('Y-m-d'));
        $this->makeOrderDirect('received', 1, now()->addDays(10)->format('Y-m-d'));

        $report = app(ReportService::class)->summary(
            now()->subDay()->format('Y-m-d'),
            now()->addDay()->format('Y-m-d')
        );

        $this->assertSame(1, $report['orders_by_status']['returned']);
        $this->assertSame(1, $report['orders_by_status']['received']);
        $this->assertSame(2, $report['total_orders']);
    }

    public function test_orders_can_be_filtered_by_returned_status(): void
    {
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/orders?status=returned')->assertOk();
    }

    public function test_owner_can_mark_order_as_returned_from_dashboard(): void
    {
        $order = $this->makeOrderDirect('received', 2, now()->addDays(10)->format('Y-m-d'));
        Book::whereKey($this->book->id)->update(['quantity' => 3]);

        $this->actingAs($this->owner)
            ->patch(route('dashboard.orders.status', $order), ['status' => 'returned'])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('returned', $order->fresh()->status);
        $this->assertSame(5, $this->stock());
    }
}