<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebBookCreateTest extends TestCase
{
    use RefreshDatabase;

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

    private function bookData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::firstOrCreate(['name' => 'Test'])->id,
            'title' => 'New Book',
            'author' => 'Author',
            'price' => 10,
            'quantity' => 3,
        ], $overrides);
    }

    public function test_owner_can_create_a_book(): void
    {
        $this->actingAs($this->makeUser('owner'))
            ->post(route('dashboard.books.store'), $this->bookData())
            ->assertRedirect(route('dashboard.books.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('books', ['title' => 'New Book', 'quantity' => 3]);
    }

    public function test_invalid_numbers_show_numeric_messages(): void
    {
        $this->actingAs($this->makeUser('owner'))->get('/locale/en');

        $this->post(route('dashboard.books.store'), $this->bookData(['price' => 100000000, 'quantity' => -1]))
            ->assertSessionHasErrors([
                'price' => 'The Price field must not be greater than 99999999.99.',
                'quantity' => 'The Quantity field must be at least 0.',
            ]);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_adding_a_category_keeps_book_input(): void
    {
        $this->actingAs($this->makeUser('owner'))
            ->from(route('dashboard.books.create'))
            ->post(route('dashboard.categories.store'), ['name' => '  Novels ', 'title' => 'Draft'])
            ->assertRedirect(route('dashboard.books.create'))
            ->assertSessionHas('success')
            ->assertSessionHasInput('title', 'Draft');

        $this->assertDatabaseHas('categories', ['name' => 'Novels']);
    }

    public function test_duplicate_category_is_rejected(): void
    {
        Category::create(['name' => 'Novels']);

        $this->actingAs($this->makeUser('owner'))
            ->post(route('dashboard.categories.store'), ['name' => 'Novels'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_borrower_cannot_create_a_book(): void
    {
        $this->actingAs($this->makeUser('borrower'))
            ->post(route('dashboard.books.store'), $this->bookData())
            ->assertForbidden();

        $this->assertDatabaseCount('books', 0);
    }
}
