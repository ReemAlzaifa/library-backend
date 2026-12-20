<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    private const DEFAULT_PER_PAGE = 15;
    private const MAX_PER_PAGE = 50;

    // الانتقالات المسموحة (للأمام فقط)
    private const NEXT_STATUS = ['preparing' => 'sent', 'sent' => 'received', 'received' => 'returned'];

    public function create(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $books = Book::whereIn('id', collect($data['items'])->pluck('book_id'))
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($data['items'] as $i => $item) {
                $book = $books[$item['book_id']];
                if ($item['quantity'] > $book->quantity) {
                    $errors["items.$i.quantity"] = [
                        "Only {$book->quantity} copies of \"{$book->title}\" are available.",
                    ];
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            // السعر والمجموع من السيرفر فقط (بالقروش لتفادي أخطاء الفاصلة)
            $totalCents = 0;
            foreach ($data['items'] as $item) {
                $totalCents += (int) round(((float) $books[$item['book_id']]->price) * 100) * $item['quantity'];
            }

            $order = Order::create([
                'user_id' => $user->id,
                'status' => 'preparing',
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'],
                'address' => $data['address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'total_price' => $totalCents / 100,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'book_id' => $item['book_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $books[$item['book_id']]->price,
                    'return_date' => $item['return_date'],
                ]);
            }

            foreach (User::where('role', 'owner')->get() as $owner) {
                $this->notify($owner, 'new_order', ['id' => $order->id, 'name' => $user->name], $order->id);
            }

            return $order->load(['borrower', 'items.book']);
        });
    }

    public function list(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        $query = Order::query()->with(['borrower', 'items.book']);

        if ($user->role === 'borrower') {
            $query->where('user_id', $user->id);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function find(User $user, Order $order): Order
    {
        $this->ensureCanView($user, $order);

        return $order->load(['borrower', 'items.book']);
    }

    public function updateStatus(User $user, Order $order, string $to): Order
    {
        $this->ensureCanView($user, $order);

        return DB::transaction(function () use ($user, $order, $to) {
            // قفل الطلب وإعادة قراءة حالته الحقيقية داخل الـ transaction
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ((self::NEXT_STATUS[$locked->status] ?? null) !== $to) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot change status from {$locked->status} to {$to}."],
                ]);
            }

            if ($to === 'sent') {
                $this->deductStock($locked);
            }

            if ($to === 'returned') {
                $this->restoreStock($locked);
            }

            $locked->update(['status' => $to]);

            $this->notify(
                $locked->borrower,
                'order_status',
                ['id' => $locked->id, 'status' => __("notifications.status.{$to}", [], $locked->borrower->locale ?: 'en')],
                $locked->id
            );

            return $locked->load(['borrower', 'items.book']);
        });
    }

    public function updatePayment(Order $order, string $paymentStatus): Order
    {
        $order->update(['payment_status' => $paymentStatus]);

        return $order->load(['borrower', 'items.book']);
    }

    private function deductStock(Order $order): void
    {
        $items = $order->items()->get();

        // ترتيب ثابت للقفل حتى ما يصير deadlock بين طلبين
        $books = Book::whereIn('id', $items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $errors = [];
        foreach ($items as $item) {
            $book = $books[$item->book_id];
            if ($item->quantity > $book->quantity) {
                $errors[] = "Not enough stock for \"{$book->title}\" (available {$book->quantity}, requested {$item->quantity}).";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['status' => $errors]);
        }

        foreach ($items as $item) {
            $books[$item->book_id]->decrement('quantity', $item->quantity);
        }
    }

    // إرجاع الكميات للمخزون بنفس ترتيب القفل المستخدم بالخصم حتى ما يصير deadlock
    private function restoreStock(Order $order): void
    {
        $items = $order->items()->get();

        $books = Book::whereIn('id', $items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $books[$item->book_id]->increment('quantity', $item->quantity);
        }
    }

    private function ensureCanView(User $user, Order $order): void
    {
        if ($user->role === 'borrower' && $order->user_id !== $user->id) {
            abort(404);
        }
    }

    private function notify(User $user, string $type, array $params, int $orderId): void
    {
        $locale = in_array($user->locale, ['ar', 'en'], true) ? $user->locale : 'en';

        Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => __("notifications.{$type}.title", $params, $locale),
            'body' => __("notifications.{$type}.body", $params, $locale),
            'data' => ['order_id' => $orderId],
            'is_read' => false,
        ]);
    }
}