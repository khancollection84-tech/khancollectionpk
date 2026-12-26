@php
  // Exactly the 8 sidebar items from CLAUDE.md — no ERP/hardware modules.
  $items = [
    ['Dashboard',  'admin.dashboard',        'admin.dashboard',   'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
    ['Orders',     'admin.orders.index',     'admin.orders.*',    'M6 2l-2 4v14h16V6l-2-4H6zM4 6h16M9 10a3 3 0 006 0'],
    ['Products',   'admin.products.index',   'admin.products.*',  'M20 7l-8-4-8 4v10l8 4 8-4V7zM12 11v10M4 7l8 4 8-4'],
    ['Categories', 'admin.categories.index', 'admin.categories.*', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
    ['Stock',      'admin.stock.index',      'admin.stock.*',     'M3 7h18M5 7v13h14V7M9 11h6'],
    ['Customers',  'admin.customers.index',  'admin.customers.*', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21a8 8 0 0116 0'],
    ['Reports',    'admin.reports.index',    'admin.reports.*',   'M4 20V10M10 20V4M16 20v-8M22 20H2'],
    ['Settings',   'admin.settings.edit',    'admin.settings.*',  'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12a7 7 0 00-.1-1.2l2-1.5-2-3.4-2.3.9a7 7 0 00-2-1.2L14.2 3h-4.4l-.4 2.6a7 7 0 00-2 1.2l-2.3-.9-2 3.4 2 1.5A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.5 2 3.4 2.3-.9a7 7 0 002 1.2l.4 2.6h4.4l.4-2.6a7 7 0 002-1.2l2.3.9 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z'],
  ];
@endphp

<aside class="adm-sidebar no-print fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink text-white" aria-label="Admin navigation">
  <div class="border-b border-white/15 px-6 py-7">
    <a href="{{ route('admin.dashboard') }}" class="block font-serif text-[20px] leading-none font-medium tracking-[0.14em] whitespace-nowrap">KHAN COLLECTION</a>
    <span class="mt-2 block text-[10px] tracking-[0.3em] text-faint uppercase">Admin Atelier</span>
  </div>

  <nav class="flex-1 overflow-y-auto py-4">
    @foreach ($items as [$label, $route, $pattern, $icon])
      <a href="{{ route($route) }}" class="adm-nav-link {{ request()->routeIs($pattern) ? 'is-active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
        <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
        <span class="flex-1">{{ $label }}</span>
        @if ($label === 'Orders' && $adminUnreadOrders > 0)
          <span class="adm-nav-badge">{{ $adminUnreadOrders }}</span>
        @elseif ($label === 'Customers' && $adminUnreadMessages > 0)
          <span class="adm-nav-badge" title="Unread contact messages">{{ $adminUnreadMessages }}</span>
        @endif
      </a>
    @endforeach
  </nav>

  <div class="border-t border-white/15 px-6 py-5 text-xs text-faint">
    <a href="{{ route('store.home') }}" target="_blank" rel="noopener" class="tracking-[0.18em] uppercase transition-colors hover:text-white">View Storefront ↗</a>
  </div>
</aside>
