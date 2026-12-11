<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebBookManageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        view()->getFinder()->prependLocation(base_path('tests/views'));
    }

    private function makeUser(string $role, string $phone = '0990000001'): User
    {
        $user = (new User)->forceFill([
            'name' => ucfirst($role),
            'phone' => $phone,
            'password' => '123456',
            'role' => $role,
            'locale' => 'en',
        ]);
        $user->save();

        return $user;
    }

    private function makeBook(): Book
    {
        return Book::forceCreate([
            'category_id' => Category::firstOrCreate(['name' => 'Test'])->id,
            'title' => 'Old Title',
            'author' => 'Author',
            'description' => 'D',
            'price' => 10,
            'quantity' => 5,
        ]);
    }

    private function orderBook(Book $book): void
    {
        $order = Order::forceCreate([
            'user_id' => $this->makeUser('borrower', '0991111111')->id,
            'status' => 'preparing', 'payment_status' => 'unpaid', 'payment_method' => 'cash',
            'address' => 'X', 'latitude' => 1, 'longitude' => 1, 'total_price' => 10,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $book->id, 'quantity' => 1,
            'unit_price' => 10, 'return_date' => '2027-01-01',
        ]);
    }

    public function test_edit_page_receives_book_and_categories(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeUser('owner'))
            ->get(route('dashboard.books.edit', $book))
            ->assertOk()
            ->assertViewHas('book', fn ($viewBook) => $viewBook->is($book))
            ->assertViewHas('categories');
    }

    public function test_owner_can_update_a_book(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeUser('owner'))
            ->put(route('dashboard.books.update', $book), ['title' => 'New Title'])
            ->assertRedirect(route('dashboard.books.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => 'New Title']);
    }

    public function test_empty_title_is_rejected(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeUser('owner'))
            ->put(route('dashboard.books.update', $book), ['title' => ''])
            ->assertSessionHasErrors('title');

        $this->assertDatabaseHas('books', ['id' => $book->id, 'title' => 'Old Title']);
    }

    public function test_owner_can_delete_an_unused_book(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeUser('owner'))
            ->from(route('dashboard.books.index'))
            ->delete(route('dashboard.books.destroy', $book))
            ->assertRedirect(route('dashboard.books.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('books', 0);
    }

    public function test_ordered_book_shows_arabic_delete_error(): void
    {
        $book = $this->makeBook();
        $this->orderBook($book);
        $this->actingAs($this->makeUser('owner'))->get('/locale/ar');

        $this->from(route('dashboard.books.index'))
            ->delete(route('dashboard.books.destroy', $book))
            ->assertRedirect(route('dashboard.books.index'))
            ->assertSessionHasErrors(['book' => __('web.book_has_orders', [], 'ar')]);

        $this->assertDatabaseCount('books', 1);
    }

    public function test_borrower_cannot_delete_a_book(): void
    {
        $book = $this->makeBook();

        $this->actingAs($this->makeUser('borrower'))
            ->delete(route('dashboard.books.destroy', $book))
            ->assertForbidden();

        $this->assertDatabaseCount('books', 1);
    }
}
