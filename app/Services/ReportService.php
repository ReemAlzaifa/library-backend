<?php

namespace App\Services;

use App\Models\Order;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportService
{
    private const MAX_DAYS = 366;
    private const STATUSES = ['preparing', 'sent', 'received'];

    public function summary(?string $from, ?string $to): array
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
}