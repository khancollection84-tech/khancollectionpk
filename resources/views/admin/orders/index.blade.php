@extends('layouts.admin')
@section('title', 'Orders')

@section('content')
  <h1 class="adm-h1 mb-6 sm:hidden">Orders</h1>

  <div class="adm-tabs mb-5">
    @php $tabs = ['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled']; @endphp
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'q' => $q])) }}"
         class="adm-tab {{ ($status ?? '') === $key ? 'is-active' : '' }}">
        {{ $label }} <span class="adm-tab-count">{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
      </a>
    @endforeach
  </div>

  <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-6 flex gap-2">
    @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
    <input type="search" name="q" value="{{ $q }}" placeholder="Search order code, name or phone…" class="adm-input" aria-label="Search orders">
    <button class="adm-btn-solid shrink-0" type="submit">Search</button>
  </form>

  {{-- Desktop table --}}
  <div class="adm-card hidden overflow-x-auto md:block">
    <table class="adm-table">
      <thead><tr><th>Order</th><th>Customer</th><th>City</th><th>Items</th><th class="text-right">Total</th><th>Status</th><th>Placed (PKT)</th></tr></thead>
      <tbody>
        @forelse ($orders as $o)
          <tr>
            <td><a href="{{ route('admin.orders.show', $o) }}" class="font-medium underline-offset-4 hover:underline">{{ $o->order_code }}</a>
              @if (! $o->admin_read_at)<span class="adm-chip adm-chip-new ml-1">New</span>@endif</td>
            <td>{{ $o->customer_name }}<span class="adm-muted block">{{ $o->phone }}</span></td>
            <td>{{ $o->city }}</td>
            <td>{{ $o->items_count }}</td>
            <td class="text-right">PKR {{ number_format($o->total) }}</td>
            <td><span class="adm-chip adm-chip-{{ $o->status }}">{{ $o->status }}</span></td>
            <td class="adm-muted">{{ \App\Support\Pkt::fmt($o->placed_at, 'd M Y, h:i A') }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="py-12 text-center text-mute">No orders match.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Mobile cards --}}
  <div class="space-y-3 md:hidden">
    @forelse ($orders as $o)
      <a href="{{ route('admin.orders.show', $o) }}" class="adm-card block p-4">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="font-medium">{{ $o->order_code }} @if (! $o->admin_read_at)<span class="adm-chip adm-chip-new ml-1">New</span>@endif</p>
            <p class="adm-muted mt-0.5">{{ $o->customer_name }} · {{ $o->city }}</p>
          </div>
          <span class="adm-chip adm-chip-{{ $o->status }}">{{ $o->status }}</span>
        </div>
        <div class="mt-3 flex items-center justify-between text-sm">
          <span class="adm-muted">{{ $o->items_count }} {{ Str::plural('item', $o->items_count) }} · {{ \App\Support\Pkt::fmt($o->placed_at, 'd M, h:i A') }}</span>
          <span class="font-medium">PKR {{ number_format($o->total) }}</span>
        </div>
      </a>
    @empty
      <p class="adm-card px-4 py-10 text-center text-sm text-mute">No orders match.</p>
    @endforelse
  </div>

  {{ $orders->links('partials.admin.pagination') }}
@endsection
