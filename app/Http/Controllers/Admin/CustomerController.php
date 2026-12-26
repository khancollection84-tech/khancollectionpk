<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Customers module tabs: registered accounts (never admins) · guest COD buyers · contact messages inbox. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['guests', 'messages'], true) ? $request->query('tab') : 'accounts';
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $per = config('admin.per_page');

        $data = match ($tab) {
            'guests' => ['guests' => Order::query()->whereNull('user_id')
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('customer_name', 'like', $like)->orWhere('phone', 'like', $like)))
                ->selectRaw("phone_normalized, MAX(customer_name) as name, MAX(phone) as phone, MAX(city) as city, COUNT(*) as orders,
                    SUM(CASE WHEN status <> 'cancelled' THEN total ELSE 0 END) as lifetime, MAX(placed_at) as last_at")
                ->groupBy('phone_normalized')->orderByDesc('last_at')->paginate($per)->withQueryString()],
            'messages' => ['messages' => ContactMessage::query()
                ->when($request->query('filter') === 'unread', fn ($w) => $w->whereNull('read_at'))
                ->latest()->latest('id')->paginate($per)->withQueryString()],
            default => ['customers' => User::query()->where('is_admin', false)
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)))
                ->withCount(['orders as orders_count' => fn ($o) => $o->counted()])
                ->withSum(['orders as lifetime_total' => fn ($o) => $o->counted()], 'total')   // cancelled orders excluded
                ->latest()->paginate($per)->withQueryString()],
        };

        return view('admin.customers.index', $data + [
            'tab' => $tab,
            'q' => $q,
            'tabCounts' => [
                'accounts' => User::query()->where('is_admin', false)->count(),
                'guests' => Order::query()->whereNull('user_id')->distinct()->count('phone_normalized'),
                'unread' => ContactMessage::query()->whereNull('read_at')->count(),
            ],
        ]);
    }
}
