<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Pkt;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures. On the Reports page revenue, AOV, daily totals and top products EXCLUDE cancelled orders; the status
 * breakdown shows them. On the dashboard (cards and Sales chart) money counts DELIVERED orders only.
 */
class ReportService
{
    /** @return array{orders:int, revenue:int, aov:int} for [from, to] (UTC bounds), cancelled excluded */
    public function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Order::query()->counted()->whereBetween('placed_at', [$from, $to])
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as revenue')->first();

        $orders = (int) $row->orders;

        return ['orders' => $orders, 'revenue' => (int) $row->revenue, 'aov' => $orders ? intdiv((int) $row->revenue, $orders) : 0];
    }

    /**
     * Dashboard cards: money and AOV from delivered orders only (same rule as the Sales chart), while the order count
     * keeps every order that is not cancelled so incoming ones stay visible.
     *
     * @return array{orders:int, revenue:int, aov:int} for [from, to] (UTC bounds)
     */
    public function deliveredTotals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Order::query()->counted()->whereBetween('placed_at', [$from, $to])
            ->selectRaw("COUNT(*) as orders,
                COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END),0) as delivered,
                COALESCE(SUM(CASE WHEN status = 'delivered' THEN total ELSE 0 END),0) as revenue")->first();

        $delivered = (int) $row->delivered;
        $revenue = (int) $row->revenue;

        return ['orders' => (int) $row->orders, 'revenue' => $revenue, 'aov' => $delivered ? intdiv($revenue, $delivered) : 0];
    }

    public function summary(string $fromYmd, string $toYmd): array
    {
        $from = Pkt::startOfDayUtc($fromYmd);
        $to = Pkt::endOfDayUtc($toYmd);
        $offset = (int) config('admin.utc_offset_hours');

        $statuses = Order::query()->whereBetween('placed_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as orders, COALESCE(SUM(total),0) as total')->groupBy('status')->get()->keyBy('status');

        $daily = Order::query()->counted()->whereBetween('placed_at', [$from, $to])
            ->selectRaw("DATE(DATE_ADD(placed_at, INTERVAL {$offset} HOUR)) as day, COUNT(*) as orders, SUM(total) as revenue")
            ->groupBy('day')->orderBy('day')->get();

        $top = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')->whereBetween('orders.placed_at', [$from, $to])
            ->selectRaw('order_items.title, order_items.sku, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as revenue')
            ->groupBy('order_items.title', 'order_items.sku')->orderByDesc('qty')->orderBy('order_items.title')->limit(10)->get();

        return [
            'totals' => $this->totals($from, $to),
            'statuses' => $statuses,
            'cancelled' => (int) ($statuses['cancelled']->orders ?? 0),
            'daily' => $daily,
            'top' => $top,
        ];
    }

    /**
     * Orders (active / cancelled) and sales per PKT day or month for the dashboard charts, gaps filled with zeros.
     * Sales are delivered orders only, on the day the order was placed (the table has no delivery date).
     *
     * @return array<string, array{caption: string, labels: list<string>, titles: list<string>, active: list<int>, cancelled: list<int>, revenue: list<int>}>
     */
    public function trends(): array
    {
        $today = Carbon::parse(Pkt::today());
        $days = collect(range(29, 0))->map(fn (int $back) => $today->copy()->subDays($back));
        $months = collect(range(11, 0))->map(fn (int $back) => $today->copy()->startOfMonth()->subMonths($back));

        $daily = $this->series($days, 'Y-m-d', '%Y-%m-%d', 'd M', 'D, d M Y');

        return [
            '7d' => ['caption' => 'last 7 days'] + array_map(fn (array $values) => array_slice($values, -7), $daily),
            '30d' => ['caption' => 'last 30 days'] + $daily,
            '12m' => ['caption' => 'last 12 months'] + $this->series($months, 'Y-m', '%Y-%m', "M 'y", 'F Y'),
        ];
    }

    /** One grouped query for the whole span ($sqlFormat must produce the same keys as $keyFormat). */
    private function series(Collection $buckets, string $keyFormat, string $sqlFormat, string $label, string $title): array
    {
        $offset = (int) config('admin.utc_offset_hours');

        $rows = Order::query()
            ->whereBetween('placed_at', [Pkt::startOfDayUtc($buckets->first()->toDateString()), Pkt::endOfDayUtc()])
            ->selectRaw("DATE_FORMAT(DATE_ADD(placed_at, INTERVAL {$offset} HOUR), '{$sqlFormat}') as bucket,
                SUM(CASE WHEN status <> 'cancelled' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = 'delivered' THEN total ELSE 0 END) as revenue")
            ->groupBy('bucket')->get()->keyBy('bucket');

        $pick = fn (string $column) => $buckets->map(fn (Carbon $b) => (int) ($rows->get($b->format($keyFormat))?->{$column} ?? 0))->all();

        return [
            'labels' => $buckets->map(fn (Carbon $b) => $b->format($label))->all(),
            'titles' => $buckets->map(fn (Carbon $b) => $b->format($title))->all(),
            'active' => $pick('active'),
            'cancelled' => $pick('cancelled'),
            'revenue' => $pick('revenue'),
        ];
    }

    /** Streams CSV rows (generator) with spreadsheet-formula neutralisation. */
    public function csvRows(string $fromYmd, string $toYmd): \Generator
    {
        yield ['Order', 'Placed (PKT)', 'Status', 'Customer', 'Phone', 'City', 'Items', 'Subtotal', 'Shipping', 'Total'];

        $query = Order::query()->with('items')->whereBetween('placed_at', [Pkt::startOfDayUtc($fromYmd), Pkt::endOfDayUtc($toYmd)])->orderBy('placed_at');

        foreach ($query->lazyById(200) as $order) {
            yield array_map([$this, 'safeCell'], [
                $order->order_code,
                Pkt::fmt($order->placed_at, 'Y-m-d H:i'),
                $order->status,
                $order->customer_name,
                $order->phone,
                $order->city,
                $order->items->map(fn ($i) => "{$i->title} ({$i->size}) x{$i->quantity}")->implode('; '),
                $order->subtotal,
                $order->shipping_fee,
                $order->total,
            ]);
        }
    }

    /** Prefixes cells that a spreadsheet would execute as a formula (=, +, -, @, tab, CR) with a single quote. */
    public function safeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
