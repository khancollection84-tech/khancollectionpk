@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
  <h1 class="adm-h1 mb-4 sm:hidden">Dashboard</h1>

  <div class="mb-6 flex flex-wrap items-end justify-between gap-4 sm:mb-8">
    <div class="hidden sm:block">
      <p class="adm-micro">{{ \App\Support\Pkt::fmt(now(), 'l, d F Y') }}</p>
      <h2 class="mt-1 text-[11px] font-semibold tracking-[0.14em] text-ink uppercase">Overview</h2>
    </div>
    <div class="flex flex-wrap gap-3">
      <a href="{{ route('store.home') }}" target="_blank" rel="noopener" class="adm-btn">View Storefront ↗</a>
      <a href="{{ route('admin.products.create') }}" class="adm-btn-solid">New Product</a>
    </div>
  </div>

  {{-- KPI strip: money counts delivered orders only (as in the Sales chart); order counts exclude cancelled orders. --}}
  <div class="adm-kpis">
    <div class="adm-kpi">
      <p class="adm-micro">Today · COD</p>
      <p class="adm-kpi-value">PKR {{ number_format($d['today']['revenue']) }}</p>
      <p class="adm-muted mt-2">Delivered orders only</p>
      <p class="adm-muted">{{ $d['today']['orders'] }} {{ Str::plural('order', $d['today']['orders']) }} placed</p>
    </div>
    <div class="adm-kpi">
      <p class="adm-micro">This Month · COD</p>
      <p class="adm-kpi-value">PKR {{ number_format($d['month']['revenue']) }}</p>
      <p class="adm-muted mt-2">Delivered orders only · avg PKR {{ number_format($d['month']['aov']) }}</p>
      <p class="adm-muted">{{ $d['month']['orders'] }} {{ Str::plural('order', $d['month']['orders']) }} placed</p>
    </div>
    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="adm-kpi">
      <p class="adm-micro">Pending Orders</p>
      <p class="adm-kpi-value">{{ $d['pending'] }}</p>
      <p class="adm-muted mt-2">{{ $d['unread_orders'] }} not yet opened</p>
    </a>
    <a href="{{ route('admin.customers.index', ['tab' => 'messages', 'filter' => 'unread']) }}" class="adm-kpi">
      <p class="adm-micro">Unread Messages</p>
      <p class="adm-kpi-value">{{ $d['unread_messages'] }}</p>
      <p class="adm-muted mt-2">Contact inbox</p>
    </a>
  </div>

  @include('admin.dashboard._charts', ['trends' => $d['trends']])

  <div class="mt-8 grid gap-8 lg:grid-cols-3">
    {{-- Recent orders --}}
    <section class="adm-card min-w-0 lg:col-span-2">
      <div class="flex items-center justify-between border-b px-5 py-4">
        <h2 class="adm-h2">Recent Orders</h2>
        <a href="{{ route('admin.orders.index') }}" class="adm-link">View all</a>
      </div>

      @forelse ($d['recent'] as $o)
        <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between gap-3 border-b px-5 py-3.5 last:border-0 hover:bg-wash">
          <div class="min-w-0">
            <p class="text-sm font-medium">{{ $o->order_code }} @if (! $o->admin_read_at)<span class="adm-chip adm-chip-new ml-1">New</span>@endif</p>
            <p class="adm-muted truncate">{{ $o->customer_name }} · {{ $o->city }} · {{ \App\Support\Pkt::fmt($o->placed_at, 'd M, h:i A') }}</p>
          </div>
          <div class="shrink-0 text-right">
            <p class="text-sm">PKR {{ number_format($o->total) }}</p>
            <span class="adm-chip adm-chip-{{ $o->status }}">{{ $o->status }}</span>
          </div>
        </a>
      @empty
        <p class="px-5 py-10 text-center text-sm text-mute">No orders yet.</p>
      @endforelse
    </section>

    {{-- Low stock --}}
    <section class="adm-card min-w-0">
      <div class="flex items-center justify-between border-b px-5 py-4">
        <h2 class="adm-h2">Low Stock <span class="font-normal text-mute">({{ $d['low_stock_count'] }})</span></h2>
        <a href="{{ route('admin.stock.index', ['filter' => 'low']) }}" class="adm-link">Manage</a>
      </div>

      @forelse ($d['low_stock'] as $r)
        <div class="flex items-center justify-between gap-3 border-b px-5 py-3 last:border-0">
          <div class="min-w-0">
            <p class="truncate text-sm">{{ $r->title }}</p>
            <p class="adm-muted break-words">@if ($r->hex)<x-admin.color-dot :hex="$r->hex" class="mr-1 align-[-1px]" />@endif{{ $r->label }}</p>
          </div>
          <span class="adm-chip {{ $r->stock === 0 ? 'adm-chip-new' : 'adm-chip-pending' }}">{{ $r->stock === 0 ? 'Sold out' : $r->stock.' left' }}</span>
        </div>
      @empty
        <p class="px-5 py-10 text-center text-sm text-mute">Everything is well stocked.</p>
      @endforelse
    </section>
  </div>
@endsection
