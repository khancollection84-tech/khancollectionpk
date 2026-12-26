{{-- Status tracker + item list for an order the viewer is entitled to see (owner or verified tracker). --}}
@php
  $currency = config('storefront.shipping.currency');
  $steps = ['pending', 'confirmed', 'dispatched', 'delivered'];
  $current = array_search($order->status, $steps, true);
  $badge = [
    'pending' => 'bg-brand-beige text-brand-charcoal border-brand-sand',
    'confirmed' => 'bg-brand-beige text-brand-charcoal border-brand-sand',
    'dispatched' => 'bg-brand-beige text-brand-gold border-brand-gold/50',
    'delivered' => 'bg-brand-black text-white border-brand-black',
    'cancelled' => 'bg-white text-brand-crimson border-brand-crimson/40',
  ][$order->status] ?? '';
@endphp

<div class="border border-gray-200 bg-white">
  <div class="p-5 sm:p-6 flex flex-wrap items-start justify-between gap-3 border-b border-gray-200">
    <div>
      <p class="text-[10px] tracking-[0.24em] uppercase text-brand-muted">Order</p>
      <p class="font-serif text-2xl tracking-[0.06em]">{{ $order->order_code }}</p>
      <p class="text-[11px] text-brand-muted mt-0.5">Placed {{ $order->placed_at->format('d M Y') }}</p>
    </div>
    <span class="border px-2.5 py-1 text-[10px] uppercase tracking-wider {{ $badge }}">{{ $order->status_label }}</span>
  </div>

  @if ($order->status !== 'cancelled' && $current !== false)
    <ol class="grid grid-cols-4 gap-1 px-5 sm:px-6 pt-5 text-center">
      @foreach ($steps as $i => $step)
        <li>
          <div class="h-[2px] {{ $i <= $current ? 'bg-brand-black' : 'bg-gray-200' }}"></div>
          <p class="mt-2 text-[9px] sm:text-[10px] tracking-[0.18em] uppercase {{ $i <= $current ? 'text-brand-black font-medium' : 'text-brand-muted' }}">{{ ucfirst($step) }}</p>
        </li>
      @endforeach
    </ol>
  @endif

  <div class="p-5 sm:p-6 text-xs divide-y divide-gray-100">
    @foreach ($order->items as $item)
      <div class="py-2.5 flex justify-between gap-4">
        <span class="min-w-0">{{ $item->title }} <span class="text-brand-muted">&middot; {{ $item->stitch_type === 'stitched' ? 'Stitched' : 'Unstitched' }} {{ $item->size }}@if ($item->color_name) &middot; {{ $item->color_name }}@endif &times; {{ $item->quantity }}</span></span>
        <span class="shrink-0">{{ $currency }} {{ number_format($item->line_total) }}</span>
      </div>
    @endforeach
    <div class="pt-3 flex justify-between"><span class="text-brand-muted uppercase tracking-[0.18em] text-[10px]">Total (COD)</span><span class="font-semibold text-sm">{{ $currency }} {{ number_format($order->total) }}</span></div>
  </div>
</div>
