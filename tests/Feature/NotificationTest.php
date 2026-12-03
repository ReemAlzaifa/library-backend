<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $phone, string $locale = 'en'): User
    {
        $user = (new User)->forceFill([
            'name' => ucfirst($role) . ' ' . $phone,
            'phone' => $phone,
            'password' => '123456',
            'role' => $role,
            'locale' => $locale,
        ]);
        $user->save();

        return $user;
    }

    private function makeNotification(User $user, bool $read = false): Notification
    {
        return Notification::forceCreate([
            'user_id' => $user->id,
            'type' => 'order_status',
            'title' => 'T',
            'body' => 'B',
            'data' => ['order_id' => 1],
            'is_read' => $read,
        ]);
    }

    public function test_user_sees_only_own_notifications(): void
    {
        $a = $this->makeUser('borrower', '0991111111');
        $b = $this->makeUser('borrower', '0992222222');
        $this->makeNotification($a);
        $this->makeNotification($a);
        $this->makeNotification($b);

        Sanctum::actingAs($a);
        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2);
    }

    public function test_mark_as_read_and_filter(): void
    {
        $a = $this->makeUser('borrower', '0991111111');
        $n = $this->makeNotification($a);
        $this->makeNotification($a);

        Sanctum::actingAs($a);
        $this->patchJson("/api/v1/notifications/{$n->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);
        // التكرار بدون خطأ
        $this->patchJson("/api/v1/notifications/{$n->id}/read")->assertOk();

        $this->getJson('/api/v1/notifications?is_read=false')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1);
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $a = $this->makeUser('borrower', '0991111111');
        $b = $this->makeUser('borrower', '0992222222');
        $n = $this->makeNotification($a);

        Sanctum::actingAs($b);
        $this->patchJson("/api/v1/notifications/{$n->id}/read")->assertStatus(404);
        $this->assertDatabaseHas('notifications', ['id' => $n->id, 'is_read' => false]);
    }

    public function test_return_reminder_is_sent_once_in_recipient_locale(): void
    {
        $borrower = $this->makeUser('borrower', '0991111111', 'ar');
        $category = Category::forceCreate(['name' => 'Test']);
        $book = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Test Book', 'author' => 'A',
            'description' => 'D', 'price' => 10, 'quantity' => 5,
        ]);
        $order = Order::forceCreate([
            'user_id' => $borrower->id, 'status' => 'sent', 'payment_status' => 'unpaid',
            'payment_method' => 'cash', 'address' => 'X', 'latitude' => 1, 'longitude' => 1, 'total_price' => 10,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => 1,
            'unit_price' => 10, 'return_date' => now()->addDay()->toDateString(),
        ]);

        $this->artisan('reminders:send-returns')->assertSuccessful();
        $this->artisan('reminders:send-returns')->assertSuccessful();

        $this->assertSame(1, Notification::where('type', 'return_reminder')->count());
        $n = Notification::where('type', 'return_reminder')->first();
        $this->assertSame($borrower->id, $n->user_id);
        $this->assertSame(['order_id' => $order->id, 'book_id' => $book->id], $n->data);
        $this->assertStringContainsString('Test Book', $n->body);
        $this->assertStringContainsString('يوم', $n->body);
    }

    private function makeReminderItem(string $returnDate): User
    {
        $borrower = $this->makeUser('borrower', '0991111111', 'ar');
        $category = Category::forceCreate(['name' => 'Test']);
        $book = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Test Book', 'author' => 'A',
            'description' => 'D', 'price' => 10, 'quantity' => 5,
        ]);
        $order = Order::forceCreate([
            'user_id' => $borrower->id, 'status' => 'sent', 'payment_status' => 'unpaid',
            'payment_method' => 'cash', 'address' => 'X', 'latitude' => 1, 'longitude' => 1, 'total_price' => 10,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => 1,
            'unit_price' => 10, 'return_date' => $returnDate,
        ]);

        return $borrower;
    }

    public function test_return_reminder_due_today_uses_today_text(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-06-15 10:00:00'));
        $borrower = $this->makeReminderItem('2026-06-15');

        $this->artisan('reminders:send-returns')->assertSuccessful();

        $n = Notification::where('user_id', $borrower->id)->where('type', 'return_reminder')->firstOrFail();
        $this->assertStringContainsString('Test Book', $n->body);
        // "اليوم"
        $this->assertStringContainsString("\u{0627}\u{0644}\u{064A}\u{0648}\u{0645}", $n->body);
        // مستحق اليوم: ما في رقم أيام بالنص
        $this->assertDoesNotMatchRegularExpression('/\d/', $n->body);
    }

    public function test_overdue_return_reminder_uses_plural_overdue_text(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-06-15 10:00:00'));
        $borrower = $this->makeReminderItem('2026-06-13');

        $this->artisan('reminders:send-returns')->assertSuccessful();

        $n = Notification::where('user_id', $borrower->id)->where('type', 'return_reminder')->firstOrFail();
        $this->assertStringContainsString('Test Book', $n->body);
        // "متأخر"
        $this->assertStringContainsString("\u{0645}\u{062A}\u{0623}\u{062E}\u{0631}", $n->body);
        // "أيام" (جمع) + الرقم 2
        $this->assertStringContainsString("\u{0623}\u{064A}\u{0627}\u{0645}", $n->body);
        $this->assertStringContainsString('2', $n->body);
    }
}