<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Services\OrderAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $orders = Order::query()->withCount('items')
            ->when(in_array($status, array_keys(OrderAdminService::TRANSITIONS), true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $digits = preg_replace('/\D+/', '', $q);

                $query->where(fn ($w) => $w->where('order_code', 'like', $like)->orWhere('customer_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->when(strlen($digits) >= 4, fn ($p) => $p->orWhere('phone_normalized', 'like', '%'.substr($digits, -10).'%')));
            })
            ->latest('placed_at')->latest('id')->paginate(config('admin.per_page'))->withQueryString();

        $counts = Order::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.orders.index', ['orders' => $orders, 'counts' => $counts, 'status' => $status, 'q' => $q]);
    }

    public function show(Order $order, OrderAdminService $service): View
    {
        if ($order->admin_read_at === null) {
            $order->forceFill(['admin_read_at' => now()])->save();
        }

        return view('admin.orders.show', ['order' => $order->load('items.color', 'user:id,name,email'), 'next' => $service->allowedFrom($order->status)]);
    }

    public function status(OrderStatusRequest $request, Order $order, OrderAdminService $service): RedirectResponse
    {
        $updated = $service->transition($order->id, $request->validated('status'), $request->boolean('restore_stock', true));

        return back()->with('status', "Order {$updated->order_code} is now {$updated->status}.");
    }

    public function slip(Order $order): View
    {
        return view('admin.orders.slip', ['order' => $order->load('items')]);
    }

    /** Polled by the bell (every 60 s): server-derived count of orders the admin has not opened yet. */
    public function pendingCount(): JsonResponse
    {
        return response()->json(['unread' => Order::query()->whereNull('admin_read_at')->count()]);
    }
}
