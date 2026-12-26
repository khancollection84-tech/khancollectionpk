@extends('layouts.admin')
@section('title', 'Order '.$order->order_code)

@section('content')
  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
      <a href="{{ route('admin.orders.index') }}" class="text-[11px] tracking-[0.18em] text-mute uppercase hover:text-ink">← All Orders</a>
      <h1 class="adm-h1 mt-1">{{ $order->order_code }}</h1>
      <p class="adm-muted">Placed {{ \App\Support\Pkt::fmt($order->placed_at) }} PKT · Cash On Delivery</p>
    </div>
    <div class="flex items-center gap-3">
      <span class="adm-chip adm-chip-{{ $order->status }}">{{ $order->status }}</span>
      <a href="{{ route('admin.orders.slip', $order) }}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm">Print COD Slip</a>
    </div>
  </div>

  @error('status')
    <p role="alert" class="adm-alert adm-alert-error mb-4"><span class="adm-alert-label">Not allowed</span>{{ $message }}</p>
  @enderror

  <div class="grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
      <section class="adm-card">
        <h2 class="adm-h2 border-b px-5 py-4">Items</h2>
        @foreach ($order->items as $i)
          <div class="flex gap-4 border-b px-5 py-4 last:border-0">
            @if ($i->image_url)
              <img src="{{ $i->image_url }}" alt="" class="h-20 w-16 shrink-0 border object-cover">
            @endif
            <div class="min-w-0 flex-1">
              <p class="text-[15px] leading-snug font-medium break-words">{{ $i->title }}</p>
              <p class="adm-muted mt-1">{{ ucfirst($i->stitch_type) }} · {{ $i->size }} · {{ $i->sku }}</p>
              @if ($i->color_name)
                <p class="mt-1 flex items-center gap-1.5 text-xs">
                  @if ($i->color)<span class="h-3 w-3 shrink-0 rounded-full border border-line-strong" style="background-color: {{ $i->color->hex_code }}" aria-hidden="true"></span>@endif
                  <span class="min-w-0 break-words">{{ $i->color_name }}</span>
                </p>
              @endif
              <p class="adm-muted mt-1">PKR {{ number_format($i->unit_price) }} × {{ $i->quantity }}</p>
            </div>
            <p class="shrink-0 text-sm font-medium">PKR {{ number_format($i->line_total) }}</p>
          </div>
        @endforeach
        <dl class="space-y-2 bg-wash px-5 py-4 text-sm">
          <div class="flex justify-between"><dt class="text-mute">Subtotal</dt><dd>PKR {{ number_format($order->subtotal) }}</dd></div>
          <div class="flex justify-between"><dt class="text-mute">Shipping</dt><dd>{{ $order->shipping_fee ? 'PKR '.number_format($order->shipping_fee) : 'Free' }}</dd></div>
          <div class="flex justify-between border-t pt-2 text-base font-semibold"><dt>Collect on delivery</dt><dd>PKR {{ number_format($order->total) }}</dd></div>
        </dl>
      </section>
    </div>

    <div class="min-w-0 space-y-6">
      <section class="adm-card adm-card-pad">
        <h2 class="adm-h2 mb-4">Delivery</h2>
        <p class="font-medium">{{ $order->customer_name }}</p>
        <p class="mt-1 text-sm break-words">{{ $order->address }}<br>{{ $order->area }}, {{ $order->city }}</p>
        <p class="mt-3 text-sm"><a href="tel:{{ $order->phone }}" class="underline-offset-4 hover:underline">{{ $order->phone }}</a></p>
        @if ($order->email)<p class="text-sm"><a href="mailto:{{ $order->email }}" class="underline-offset-4 hover:underline">{{ $order->email }}</a></p>@endif
        @if ($order->notes)<p class="mt-4 border-l-2 border-ink bg-wash px-3 py-2 text-sm break-words">{{ $order->notes }}</p>@endif
        <p class="adm-muted mt-4">{{ $order->user ? 'Registered customer: '.$order->user->name : 'Guest checkout' }}</p>
      </section>

      <section class="adm-card adm-card-pad">
        <h2 class="adm-h2 mb-4">Update Status</h2>

        @if ($next === [])
          <p class="text-sm text-mute">This order is {{ $order->status }} — no further changes are possible.
            @if ($order->status === 'cancelled') <br>{{ $order->stock_restored_at ? 'Stock was restored '.\App\Support\Pkt::fmt($order->stock_restored_at).' PKT.' : 'Stock was not restored.' }} @endif
          </p>
        @else
          <div class="space-y-3">
            @foreach ($next as $to)
              @if ($to !== 'cancelled')
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                  @csrf @method('PATCH')
                  <input type="hidden" name="status" value="{{ $to }}">
                  <button class="adm-btn-solid w-full" type="submit">Mark {{ ucfirst($to) }}</button>
                </form>
              @endif
            @endforeach

            @if (in_array('cancelled', $next, true))
              <form method="POST" action="{{ route('admin.orders.status', $order) }}" data-confirm="Cancel order {{ $order->order_code }}? This cannot be undone.">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="cancelled">
                <label class="mb-3 flex items-center gap-2 text-xs text-mute">
                  <input type="hidden" name="restore_stock" value="0">
                  <input type="checkbox" name="restore_stock" value="1" checked class="accent-ink"> Return items to stock
                </label>
                <button class="adm-btn-danger w-full" type="submit">Cancel Order</button>
              </form>
            @endif
          </div>
        @endif
      </section>
    </div>
  </div>
@endsection
