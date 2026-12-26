<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Support\Pkt;

class DashboardService
{
    public function __construct(private ReportService $reports, private StockService $stock) {}

    public function overview(): array
    {
        $today = Pkt::today();
        $monthStart = substr($today, 0, 8).'01';

        $lowStock = $this->stock->alerts(8);

        return [
            'today' => $this->reports->deliveredTotals(Pkt::startOfDayUtc($today), Pkt::endOfDayUtc($today)),
            'month' => $this->reports->deliveredTotals(Pkt::startOfDayUtc($monthStart), Pkt::endOfDayUtc($today)),
            'trends' => $this->reports->trends(),
            'pending' => Order::query()->where('status', 'pending')->count(),
            'unread_orders' => Order::query()->whereNull('admin_read_at')->count(),
            'unread_messages' => ContactMessage::query()->whereNull('read_at')->count(),
            'low_stock_count' => $lowStock['count'],
            'low_stock' => $lowStock['rows'],
            'recent' => Order::query()->withCount('items')->latest('placed_at')->latest('id')->limit(8)->get(),
        ];
    }
}
