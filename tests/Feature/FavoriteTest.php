<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoriteTest extends TestCase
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
            'category_id' => $category->id, 'title' => $title, 'author' => 'A',
            'description' => 'D', 'price' => 10, 'quantity' => 5,
        ]);
    }

    public function test_add_favorite_is_idempotent_and_marks_book(): void
    {
        $user = $this->makeUser('borrower', '0991111111');
        $book = $this->makeBook('Book One');

        Sanctum::actingAs($user);
        $this->postJson("/api/v1/favorites/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);
        $this->postJson("/api/v1/favorites/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->assertSame(1, Favorite::count());
        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonPath('data.items.0.is_favorite', true);
    }

    public function test_list_shows_only_own_favorites(): void
    {
        $a = $this->makeUser('borrower', '0991111111');
        $b = $this->makeUser('borrower', '0992222222');
        $bookA = $this->makeBook('Book A');
        $bookB = $this->makeBook('Book B');
        Favorite::forceCreate(['user_id' => $a->id, 'book_id' => $bookA->id]);
        Favorite::forceCreate(['user_id' => $b->id, 'book_id' => $bookB->id]);

        Sanctum::actingAs($a);
        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.id', $bookA->id)
            ->assertJsonPath('data.items.0.is_favorite', true);
    }

    public function test_remove_favorite_is_idempotent(): void
    {
        $user = $this->makeUser('borrower', '0991111111');
        $book = $this->makeBook('Book One');
        Favorite::forceCreate(['user_id' => $user->id, 'book_id' => $book->id]);

        Sanctum::actingAs($user);
        $this->deleteJson("/api/v1/favorites/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.is_favorite', false);
        $this->deleteJson("/api/v1/favorites/{$book->id}")->assertOk();

        $this->assertSame(0, Favorite::count());
    }

    public function test_owner_is_forbidden_and_unknown_book_is_404(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991111111');

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/favorites')->assertStatus(403);

        Sanctum::actingAs($borrower);
        $this->postJson('/api/v1/favorites/9999')->assertStatus(404);
    }
}