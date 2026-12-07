<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebDashboardTest extends TestCase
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

    public function test_owner_can_login_and_is_redirected_to_report(): void
    {
        $this->makeUser('owner', '0990000001');

        $this->post('/login', ['phone' => '0990000001', 'password' => '123456'])
            ->assertRedirect(route('dashboard.report'));

        $this->assertAuthenticated();
    }

    public function test_borrower_cannot_login_to_dashboard(): void
    {
        $this->makeUser('borrower', '0991234567');

        $this->from('/login')
            ->post('/login', ['phone' => '0991234567', 'password' => '123456'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }

    public function test_wrong_password_shows_arabic_error_by_default(): void
    {
        $this->makeUser('owner', '0990000001');

        $this->from('/login')
            ->post('/login', ['phone' => '0990000001', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['phone' => "\u{0631}\u{0642}\u{0645} \u{0627}\u{0644}\u{0647}\u{0627}\u{062A}\u{0641} \u{0623}\u{0648} \u{0643}\u{0644}\u{0645}\u{0629} \u{0627}\u{0644}\u{0645}\u{0631}\u{0648}\u{0631} \u{063A}\u{064A}\u{0631} \u{0635}\u{062D}\u{064A}\u{062D}\u{0629}."]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard/report')->assertRedirect(route('login'));
    }

    public function test_borrower_session_is_forbidden_from_report(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');

        $this->actingAs($borrower)->get('/dashboard/report')->assertForbidden();
    }

    public function test_report_shows_correct_numbers_for_fixed_dates(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $this->makeOrder($borrower, 'preparing', '2026-12-01 09:00:00', [1, 2]);
        $this->makeOrder($borrower, 'received', '2026-12-02 09:00:00', [1]);
        $this->makeOrder($borrower, 'sent', '2026-11-30 23:00:00', [5]);

        $this->actingAs($owner)
            ->get('/dashboard/report?from=2026-12-01&to=2026-12-03')
            ->assertOk()
            ->assertSee('id="total-orders">2<', false)
            ->assertSee('id="total-books">4<', false)
            ->assertSee('2026-12-02');
    }

    public function test_locale_switch_changes_dir_and_survives_logout(): void
    {
        $owner = $this->makeUser('owner', '0990000001');

        $this->get('/login')->assertSee('dir="rtl"', false);

        $this->get('/locale/en')->assertRedirect();
        $this->get('/login')->assertSee('dir="ltr"', false);

        $this->actingAs($owner)->post('/logout')->assertRedirect(route('login'));
        $this->get('/login')->assertSee('dir="ltr"', false);
    }

    public function test_unknown_locale_returns_404(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_report_shows_top_books_in_range_ordered_by_quantity(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');
        $category = Category::firstOrCreate(['name' => 'Test']);
        $popular = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Popular Book', 'author' => 'Author P',
            'description' => 'D', 'price' => 10, 'quantity' => 50,
        ]);
        $other = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Other Book', 'author' => 'Author O',
            'description' => 'D', 'price' => 10, 'quantity' => 50,
        ]);
        $outside = Book::forceCreate([
            'category_id' => $category->id, 'title' => 'Outside Book', 'author' => 'Author X',
            'description' => 'D', 'price' => 10, 'quantity' => 50,
        ]);

        $rows = [
            ['2026-12-01 09:00:00', [[$popular, 3], [$other, 1]]],
            ['2026-12-02 09:00:00', [[$popular, 2]]],
            ['2026-11-30 23:00:00', [[$outside, 9]]],
        ];
        foreach ($rows as [$createdAt, $items]) {
            $order = Order::forceCreate([
                'user_id' => $borrower->id, 'status' => 'preparing', 'payment_status' => 'unpaid',
                'payment_method' => 'cash', 'address' => 'X', 'latitude' => 1, 'longitude' => 1,
                'total_price' => 10, 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);
            foreach ($items as [$book, $quantity]) {
                OrderItem::forceCreate([
                    'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => $quantity,
                    'unit_price' => 10, 'return_date' => '2027-01-01',
                ]);
            }
        }

        $this->actingAs($owner)
            ->get('/dashboard/report?from=2026-12-01&to=2026-12-03')
            ->assertOk()
            ->assertSee('id="top-books"', false)
            ->assertSeeInOrder(['Popular Book', 'Other Book'])
            ->assertDontSee('Outside Book');
    }

    public function test_invalid_date_shows_validation_error_on_report(): void
    {
        $owner = $this->makeUser('owner', '0990000001');

        $this->actingAs($owner)
            ->from('/dashboard/report')
            ->get('/dashboard/report?from=bad')
            ->assertRedirect('/dashboard/report')
            ->assertSessionHasErrors('from');
    }
}