<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    protected $signature = 'reminders:send-returns';

    protected $description = 'Create return_reminder notifications for order items due within 2 days';

    public function handle(NotificationService $notifications): int
    {
        $today = now()->startOfDay();
        $limit = $today->copy()->addDays(2);

        $items = OrderItem::query()
            ->with(['order.borrower', 'book'])
            ->whereNull('reminder_sent_at')
            ->whereDate('return_date', '<=', $limit->toDateString())
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['sent', 'received']))
            ->get();

        $count = 0;
        foreach ($items as $item) {
            // نعلّم العنصر أولاً بشكل ذري حتى ما يتكرر التذكير لو تشغّل الأمر مرتين بنفس اللحظة
            $claimed = OrderItem::whereKey($item->id)
                ->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => now()]);

            if (! $claimed) {
                continue;
            }

            $diff = (int) $today->diffInDays($item->return_date->copy()->startOfDay(), false);
            $bodyKey = $diff > 0 ? 'body_before' : ($diff === 0 ? 'body_today' : 'body_overdue');
            $days = abs($diff);

            $notifications->create(
                $item->order->borrower,
                'return_reminder',
                ['book' => $item->book->title, 'days' => $days],
                ['order_id' => $item->order_id, 'book_id' => $item->book_id],
                $bodyKey
            );
            $count++;
        }

        $this->info("Sent {$count} reminder(s).");

        return self::SUCCESS;
    }
}