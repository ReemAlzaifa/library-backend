<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookCoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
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

    private function makeBook(array $extra = []): Book
    {
        return Book::forceCreate(array_merge([
            'category_id' => Category::firstOrCreate(['name' => 'Test'])->id,
            'title' => 'Old Title',
            'author' => 'Author',
            'description' => 'D',
            'price' => 10,
            'quantity' => 5,
        ], $extra));
    }

    // بايتات PNG حقيقية (1x1) لأنو gd مو موجودة فما منقدر نستعمل fake()->image()
    private function png(string $name = 'cover.png', int $padKb = 0): UploadedFile
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        if ($padKb > 0) {
            $bytes .= str_repeat("\0", $padKb * 1024);
        }

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    public function test_owner_can_create_a_book_with_cover(): void
    {
        $this->actingAs($this->makeUser('owner'))
            ->post(route('dashboard.books.store'), $this->bookData(['cover' => $this->png()]))
            ->assertRedirect(route('dashboard.books.index'))
            ->assertSessionHas('success');

        $book = Book::firstOrFail();
        $this->assertMatchesRegularExpression('/^covers\/[A-Za-z0-9]{40}\.png$/', $book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);
    }

    public function test_replacing_the_cover_deletes_the_old_file(): void
    {
        $owner = $this->makeUser('owner');
        $book = $this->makeBook();

        $this->actingAs($owner)
            ->put(route('dashboard.books.update', $book), ['cover' => $this->png('a.png')])
            ->assertSessionHasNoErrors();
        $old = $book->fresh()->cover_image;
        Storage::disk('public')->assertExists($old);

        $this->actingAs($owner)
            ->put(route('dashboard.books.update', $book), ['cover' => $this->png('b.png')])
            ->assertSessionHasNoErrors();
        $new = $book->fresh()->cover_image;

        $this->assertNotSame($old, $new);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }

    public function test_update_without_cover_keeps_the_existing_one(): void
    {
        $owner = $this->makeUser('owner');
        $book = $this->makeBook();

        $this->actingAs($owner)
            ->put(route('dashboard.books.update', $book), ['cover' => $this->png()]);
        $path = $book->fresh()->cover_image;

        $this->actingAs($owner)
            ->put(route('dashboard.books.update', $book), ['title' => 'New Title'])
            ->assertSessionHasNoErrors();

        $this->assertSame($path, $book->fresh()->cover_image);
        Storage::disk('public')->assertExists($path);
    }

    public function test_deleting_a_book_deletes_its_cover(): void
    {
        $owner = $this->makeUser('owner');
        $book = $this->makeBook();

        $this->actingAs($owner)
            ->put(route('dashboard.books.update', $book), ['cover' => $this->png()]);
        $path = $book->fresh()->cover_image;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($owner)
            ->from(route('dashboard.books.index'))
            ->delete(route('dashboard.books.destroy', $book))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('books', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_svg_cover_is_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'cover.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>'
        );

        $this->actingAs($this->makeUser('owner'))
            ->post(route('dashboard.books.store'), $this->bookData(['cover' => $svg]))
            ->assertSessionHasErrors('cover');

        $this->assertDatabaseCount('books', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_text_file_renamed_to_png_is_rejected(): void
    {
        // ملف حقيقي على القرص: fake() بيحدد الـ MIME من الامتداد فما بيمثّل الحالة
        $tmp = tempnam(sys_get_temp_dir(), 'cov');
        file_put_contents($tmp, 'this is not an image');
        $fake = new UploadedFile($tmp, 'cover.png', null, null, true);

        $this->actingAs($this->makeUser('owner'))
            ->post(route('dashboard.books.store'), $this->bookData(['cover' => $fake]))
            ->assertSessionHasErrors('cover');

        $this->assertDatabaseCount('books', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_cover_larger_than_two_mb_is_rejected(): void
    {
        $this->actingAs($this->makeUser('owner'))->get('/locale/en');

        $this->post(route('dashboard.books.store'), $this->bookData(['cover' => $this->png('big.png', 3072)]))
            ->assertSessionHasErrors([
                'cover' => 'The Cover image must not be larger than 2048 kilobytes.',
            ]);

        $this->assertDatabaseCount('books', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_api_ignores_cover_and_returns_null_url(): void
    {
        Sanctum::actingAs($this->makeUser('owner'));

        $this->post('/api/v1/books', $this->bookData(['cover' => $this->png()]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.cover_image', null)
            ->assertJsonPath('data.cover_image_url', null);

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_api_returns_cover_image_url(): void
    {
        $withCover = $this->makeBook(['title' => 'With', 'cover_image' => 'covers/abc.png']);
        $without = $this->makeBook(['title' => 'Without']);
        Sanctum::actingAs($this->makeUser('borrower', '0992222222'));

        $this->getJson('/api/v1/books/' . $withCover->id)
            ->assertOk()
            ->assertJsonPath('data.cover_image', 'covers/abc.png')
            ->assertJsonPath('data.cover_image_url', Storage::disk('public')->url('covers/abc.png'));

        $this->getJson('/api/v1/books/' . $without->id)
            ->assertOk()
            ->assertJsonPath('data.cover_image_url', null);
    }
}