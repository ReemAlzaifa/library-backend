<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    public const DEFAULT_LIMIT = 10;

    private const MAX_DAYS = 366;
    private const STATUSES = ['preparing', 'sent', 'received', 'returned'];

    public function summary(?string $from, ?string $to): array
    {
        [$start, $end] = $this->resolveRange($from, $to);

        $rangeStart = $start->copy()->startOfDay()->toDateTimeString();
        $rangeEnd = $end->copy()->endOfDay()->toDateTimeString();

        $byStatus = Order::query()
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status');

        $ordersByDay = Order::query()
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as c'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('c', 'd');

        $booksByDay = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$rangeStart, $rangeEnd])
            ->select(DB::raw('DATE(orders.created_at) as d'), DB::raw('SUM(order_items.quantity) as q'))
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->pluck('q', 'd');

        $statusCounts = [];
        foreach (self::STATUSES as $status) {
            $statusCounts[$status] = (int) ($byStatus[$status] ?? 0);
        }

        $daily = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $key = $day->format('Y-m-d');
            $daily[] = [
                'date' => $key,
                'orders' => (int) ($ordersByDay[$key] ?? 0),
                'books' => (int) ($booksByDay[$key] ?? 0),
            ];
        }

        return [
            'from' => $start->format('Y-m-d'),
            'to' => $end->format('Y-m-d'),
            'total_orders' => array_sum($statusCounts),
            'total_borrowed_books' => (int) $booksByDay->sum(),
            'orders_by_status' => $statusCounts,
            'daily' => $daily,
        ];
    }

    // الكتب الأكثر استعارة بنفس منطق summary: كل الحالات حسب orders.created_at
    public function topBooks(?string $from, ?string $to, int $limit = self::DEFAULT_LIMIT): array
    {
        [$start, $end] = $this->resolveRange($from, $to);

        $rangeStart = $start->copy()->startOfDay()->toDateTimeString();
        $rangeEnd = $end->copy()->endOfDay()->toDateTimeString();

        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->whereBetween('orders.created_at', [$rangeStart, $rangeEnd])
            ->select(
                'books.id as book_id',
                'books.title',
                'books.author',
                DB::raw('SUM(order_items.quantity) as total_quantity'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as orders_count')
            )
            ->groupBy('books.id', 'books.title', 'books.author')
            ->orderByDesc('total_quantity')
            ->orderBy('books.id')
            ->limit($limit)
            ->get();

        return [
            'from' => $start->format('Y-m-d'),
            'to' => $end->format('Y-m-d'),
            'limit' => $limit,
            'items' => $rows->map(fn ($row) => [
                'book_id' => (int) $row->book_id,
                'title' => $row->title,
                'author' => $row->author,
                'total_quantity' => (int) $row->total_quantity,
                'orders_count' => (int) $row->orders_count,
            ])->all(),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function resolveRange(?string $from, ?string $to): array
    {
        $end = $to
            ? Carbon::createFromFormat('Y-m-d', $to, 'UTC')->startOfDay()
            : Carbon::now('UTC')->startOfDay();
        $start = $from
            ? Carbon::createFromFormat('Y-m-d', $from, 'UTC')->startOfDay()
            : $end->copy()->startOfMonth();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'to' => ['The to date must be on or after the from date.'],
            ]);
        }

        if (((int) $start->diffInDays($end)) + 1 > self::MAX_DAYS) {
            throw ValidationException::withMessages([
                'to' => ['The date range may not exceed ' . self::MAX_DAYS . ' days.'],
            ]);
        }

        return [$start, $end];
    }
}