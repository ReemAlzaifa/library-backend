<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebBookIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // نفحص بيانات الـ controller بدون الاعتماد على تصميم الصفحة
        view()->getFinder()->prependLocation(base_path('tests/views'));
    }

    private function makeUser(string $role): User
    {
        $user = (new User)->forceFill([
            'name' => ucfirst($role),
            'phone' => '0990000001',
            'password' => '123456',
            'role' => $role,
            'locale' => 'en',
        ]);
        $user->save();

        return $user;
    }

    private function makeBook(string $title, string $categoryName): Book
    {
        return Book::forceCreate([
            'category_id' => Category::firstOrCreate(['name' => $categoryName])->id,
            'title' => $title,
            'author' => 'Author',
            'description' => 'D',
            'price' => 10,
            'quantity' => 5,
        ]);
    }

    public function test_owner_can_filter_books_and_links_keep_filters(): void
    {
        $match = $this->makeBook('Laravel Basics', 'Programming');
        $this->makeBook('Laravel Stories', 'Novels');
        $this->makeBook('Cooking', 'Programming');

        $this->actingAs($this->makeUser('owner'))
            ->get(route('dashboard.books.index', ['search' => 'Laravel', 'category_id' => $match->category_id]))
            ->assertOk()
            ->assertViewIs('dashboard.books.index')
            ->assertViewHas('categories')
            ->assertViewHas('books', fn ($books) => $books->pluck('title')->all() === ['Laravel Basics']
                && str_contains($books->url(2), 'search=Laravel'));
    }

    public function test_empty_filters_show_all_books(): void
    {
        $this->makeBook('First', 'Programming');
        $this->makeBook('Second', 'Novels');

        $this->actingAs($this->makeUser('owner'))
            ->get('/dashboard/books?search=&category_id=')
            ->assertOk()
            ->assertViewHas('books', fn ($books) => $books->total() === 2);
    }

    public function test_borrower_cannot_list_books(): void
    {
        $this->actingAs($this->makeUser('borrower'))
            ->get(route('dashboard.books.index'))
            ->assertForbidden();
    }
}
