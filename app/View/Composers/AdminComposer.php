<?php

namespace App\View\Composers;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Support\Pkt;
use Illuminate\View\View;

/** Server-derived counters for the admin shell: new-order bell and unread contact messages. */
class AdminComposer
{
    private ?array $counts = null;

    public function compose(View $view): void
    {
        // Layout, sidebar and topbar each compose: count once per request (this class is a singleton).
        $this->counts ??= [
            'adminUnreadOrders' => Order::query()->whereNull('admin_read_at')->count(),
            'adminUnreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
        ];

        $view->with($this->counts + [
            'adminNowPkt' => Pkt::fmt(now(), 'D, d M Y • h:i:s A'),
        ]);
    }
}
