<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $borrower;
    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();

        view()->getFinder()->prependLocation(base_path('tests/views'));

        $this->owner = $this->makeUser('owner', '0990000001');
        $this->borrower = $this->makeUser('borrower', '0991111111');
        $this->book = Book::forceCreate([
            'category_id' => Category::forceCreate(['name' => 'Test'])->id,
            'title' => 'Test Book',
            'author' => 'Author',
            'description' => 'D',
            'price' => 10,
            'quantity' => 5,
        ]);
    }

    private function makeUser(string $role, string $phone): User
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

    private function makeOrder(int $quantity = 2, string $status = 'preparing'): Order
    {
        $order = Order::forceCreate([
            'user_id' => $this->borrower->id,
            'status' => $status, 'payment_status' => 'unpaid', 'payment_method' => 'transfer',
            'address' => 'X', 'latitude' => 1, 'longitude' => 1, 'total_price' => 10 * $quantity,
        ]);
        OrderItem::forceCreate([
            'order_id' => $order->id, 'book_id' => $this->book->id, 'quantity' => $quantity,
            'unit_price' => 10, 'return_date' => '2027-01-01',
        ]);

        return $order;
    }

    public function test_index_filters_by_status(): void
    {
        $this->makeOrder();
        $sent = $this->makeOrder(1, 'sent');

        $this->actingAs($this->owner)
            ->get(route('dashboard.orders.index', ['status' => 'sent']))
            ->assertOk()
            ->assertViewHas('status', 'sent')
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->is($sent));
    }

    public function test_show_loads_order_relations(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner)
            ->get(route('dashboard.orders.show', $order))
            ->assertOk()
            ->assertViewHas('order', fn ($viewOrder) => $viewOrder->relationLoaded('borrower')
                && $viewOrder->relationLoaded('items')
                && $viewOrder->relationLoaded('paymentProof'));
    }

    public function test_sending_an_order_deducts_stock(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner)
            ->patch(route('dashboard.orders.status', $order), ['status' => 'sent'])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('sent', $order->fresh()->status);
        $this->assertSame(3, (int) $this->book->fresh()->quantity);
    }

    public function test_short_stock_shows_arabic_error(): void
    {
        $order = $this->makeOrder(9);
        $this->actingAs($this->owner)->get('/locale/ar');

        $this->from(route('dashboard.orders.show', $order))
            ->patch(route('dashboard.orders.status', $order), ['status' => 'sent'])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHasErrors(['status' => __('web.order_stock_short', [], 'ar')]);

        $this->assertSame('preparing', $order->fresh()->status);
        $this->assertSame(5, (int) $this->book->fresh()->quantity);
    }

    public function test_skipping_a_status_is_rejected(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->owner)->get('/locale/ar');

        $this->from(route('dashboard.orders.show', $order))
            ->patch(route('dashboard.orders.status', $order), ['status' => 'received'])
            ->assertSessionHasErrors(['status' => __('web.order_transition_invalid', [], 'ar')]);

        $this->assertSame('preparing', $order->fresh()->status);
    }

    public function test_unknown_status_shows_translated_validation_message(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->owner)->get('/locale/ar');
        $message = __('web.validation.in', ['attribute' => __('web.status_label', [], 'ar')], 'ar');

        $this->from(route('dashboard.orders.show', $order))
            ->patch(route('dashboard.orders.status', $order), ['status' => 'lost'])
            ->assertSessionHasErrors(['status' => $message]);
    }

    public function test_owner_can_mark_order_as_paid(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner)
            ->patch(route('dashboard.orders.payment', $order), ['payment_status' => 'paid'])
            ->assertRedirect(route('dashboard.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_owner_can_download_payment_proof(): void
    {
        Storage::fake('local');
        $order = $this->makeOrder();
        Storage::disk('local')->put('payment-proofs/a.pdf', '%PDF-1.4');
        PaymentProof::forceCreate(['order_id' => $order->id, 'path' => 'payment-proofs/a.pdf', 'size' => 8]);

        $this->actingAs($this->owner)
            ->get(route('dashboard.orders.proof', $order))
            ->assertDownload("order-{$order->id}-payment-proof.pdf");
    }

    public function test_missing_payment_proof_returns_404(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->owner)
            ->get(route('dashboard.orders.proof', $order))
            ->assertNotFound();
    }

    public function test_borrower_cannot_use_order_pages(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->borrower);

        $this->get(route('dashboard.orders.index'))->assertForbidden();
        $this->patch(route('dashboard.orders.status', $order), ['status' => 'sent'])->assertForbidden();
    }
}
