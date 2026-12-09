<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use RefreshDatabase;

    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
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

    private function makeBook(int $quantity = 50): Book
    {
        $category = Category::firstOrCreate(['name' => 'Test']);

        return Book::forceCreate([
            'category_id' => $category->id,
            'title' => 'Test Book ' . uniqid(),
            'author' => 'Test Author',
            'description' => 'Test description',
            'price' => 10.00,
            'quantity' => $quantity,
        ]);
    }

    private function makeOrder(User $borrower, string $method = 'transfer', string $payment = 'unpaid'): Order
    {
        $order = Order::forceCreate([
            'user_id' => $borrower->id, 'status' => 'preparing', 'payment_status' => $payment,
            'payment_method' => $method, 'address' => 'Damascus', 'latitude' => 33.5, 'longitude' => 36.2,
            'total_price' => 10,
        ]);

        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $this->makeBook()->id, 'quantity' => 1,
            'unit_price' => 10, 'return_date' => '2027-01-01',
        ]);

        return $order;
    }

    // ملف حقيقي على القرص (مو fake) حتى يتحدّد الـ mime من المحتوى
    private function makeFile(string $content, string $name = 'proof.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pp');
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }

    private function pdf(int $kb = 1): UploadedFile
    {
        return $this->makeFile("%PDF-1.4\n" . str_repeat('0', $kb * 1024) . "\n%%EOF");
    }

    private function upload(Order $order, UploadedFile $file)
    {
        return $this->withHeader('Accept', 'application/json')
            ->post("/api/v1/orders/{$order->id}/payment-proof", ['proof' => $file]);
    }

    public function test_borrower_can_upload_proof_for_unpaid_transfer_order(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_payment_proof', true);

        $proof = PaymentProof::where('order_id', $order->id)->firstOrFail();
        $this->assertStringStartsWith('payment-proofs/', $proof->path);
        Storage::disk('local')->assertExists($proof->path);
    }

    public function test_second_upload_replaces_the_first_one(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())->assertOk();
        $oldPath = PaymentProof::where('order_id', $order->id)->firstOrFail()->path;

        $this->upload($order, $this->pdf(2))->assertOk();
        $newPath = PaymentProof::where('order_id', $order->id)->firstOrFail()->path;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);
        $this->assertDatabaseCount('payment_proofs', 1);
    }

    public function test_non_pdf_file_is_rejected(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $png = $this->makeFile("\x89PNG\r\n\x1a\n" . str_repeat('0', 1024), 'proof.png');
        $this->upload($order, $png)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_text_file_renamed_to_pdf_is_rejected(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $fake = $this->makeFile(str_repeat('just plain text. ', 200), 'proof.pdf');
        $this->upload($order, $fake)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_file_larger_than_5mb_is_rejected(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf(5121))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_missing_file_is_rejected(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->withHeader('Accept', 'application/json')
            ->post("/api/v1/orders/{$order->id}/payment-proof", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);
    }

    public function test_cash_order_cannot_receive_proof(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower, 'cash');

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_paid_order_cannot_receive_proof(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower, 'transfer', 'paid');

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_owner_cannot_use_upload_route(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($owner);
        $this->upload($order, $this->pdf())->assertStatus(403);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_other_borrower_gets_404_on_upload(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $other = $this->makeUser('borrower', '0997654321');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($other);
        $this->upload($order, $this->pdf())->assertStatus(404);

        $this->assertDatabaseCount('payment_proofs', 0);
    }

    public function test_upload_requires_authentication(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        $this->upload($order, $this->pdf())->assertStatus(401);
    }

    public function test_order_owner_and_borrower_can_download_proof(): void
    {
        $owner = $this->makeUser('owner', '0990000001');
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())->assertOk();

        $mine = $this->getJson("/api/v1/orders/{$order->id}/payment-proof");
        $mine->assertOk();
        $this->assertStringContainsString('application/pdf', $mine->headers->get('Content-Type'));
        $this->assertSame('nosniff', $mine->headers->get('X-Content-Type-Options'));

        Sanctum::actingAs($owner);
        $theirs = $this->getJson("/api/v1/orders/{$order->id}/payment-proof");
        $theirs->assertOk();
        $this->assertStringContainsString('application/pdf', $theirs->headers->get('Content-Type'));
    }

    public function test_other_borrower_gets_404_on_download(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $other = $this->makeUser('borrower', '0997654321');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->upload($order, $this->pdf())->assertOk();

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/orders/{$order->id}/payment-proof")->assertStatus(404);
    }

    public function test_download_without_proof_returns_404(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $order = $this->makeOrder($borrower);

        Sanctum::actingAs($borrower);
        $this->getJson("/api/v1/orders/{$order->id}/payment-proof")->assertStatus(404);
    }

    public function test_payment_info_returns_account_details(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');

        Sanctum::actingAs($borrower);
        $this->getJson('/api/v1/payment-info')
            ->assertOk()
            ->assertJsonPath('data.provider', config('payment.account.provider'))
            ->assertJsonPath('data.account_number', config('payment.account.number'))
            ->assertJsonPath('data.account_holder', config('payment.account.holder'))
            ->assertJsonPath('data.instructions', config('payment.account.instructions.en'));
    }

    public function test_payment_info_requires_authentication(): void
    {
        $this->getJson('/api/v1/payment-info')->assertStatus(401);
    }

    public function test_borrower_can_create_transfer_order(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook();

        Sanctum::actingAs($borrower);
        $this->postJson('/api/v1/orders', [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'transfer',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 1,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.payment_method', 'transfer')
            ->assertJsonPath('data.has_payment_proof', false);
    }

    public function test_unknown_payment_method_is_rejected(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        $book = $this->makeBook();

        Sanctum::actingAs($borrower);
        $this->postJson('/api/v1/orders', [
            'address' => 'Damascus',
            'latitude' => 33.5,
            'longitude' => 36.2,
            'payment_method' => 'bitcoin',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 1,
                'return_date' => now()->addDays(10)->format('Y-m-d'),
            ]],
        ])->assertStatus(422);
    }

    public function test_payment_info_is_localized_by_accept_language(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');

        // لازم النص العربي يختلف عن الإنكليزي حتى يكون الاختبار ذا معنى
        $this->assertNotSame(
            config('payment.account.instructions.ar'),
            config('payment.account.instructions.en')
        );

        Sanctum::actingAs($borrower);
        $this->withHeader('Accept-Language', 'ar')
            ->getJson('/api/v1/payment-info')
            ->assertOk()
            ->assertJsonPath('data.instructions', config('payment.account.instructions.ar'));

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/payment-info')
            ->assertOk()
            ->assertJsonPath('data.instructions', config('payment.account.instructions.en'));
    }

    public function test_proof_upload_is_rate_limited_after_10_attempts(): void
    {
        $borrower = $this->makeUser('borrower', '0991234567');
        // طلب cash: كل محاولة بترجع 422 بس بتنحسب على الـ throttle
        $order = $this->makeOrder($borrower, 'cash');

        Sanctum::actingAs($borrower);
        for ($i = 0; $i < 10; $i++) {
            $this->upload($order, $this->pdf())->assertStatus(422);
        }

        $this->upload($order, $this->pdf())->assertStatus(429);
    }
}