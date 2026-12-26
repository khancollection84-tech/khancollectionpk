@extends('layouts.app', ['title' => 'Order Confirmed', 'minimalHeader' => true])

@php($currency = config('storefront.shipping.currency'))

@section('content')
  <div class="max-w-[1320px] mx-auto px-4 sm:px-8 py-8 sm:py-14 min-h-[65vh]">
    <div class="max-w-2xl mx-auto border border-gray-200 bg-brand-beige/30 p-7 sm:p-12 text-center space-y-6 receipt-animate">
      <div class="w-12 h-12 rounded-full border border-brand-black mx-auto flex items-center justify-center">
        <svg class="w-5 h-5 text-brand-black" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
      </div>

      <div>
        <p class="text-[10px] tracking-[0.32em] uppercase text-brand-gold mb-1.5">Order Confirmed</p>
        <h1 class="font-serif text-3xl sm:text-4xl tracking-[0.08em] uppercase font-normal">Thank You For Your Order</h1>
        <p class="text-xs text-brand-muted font-light mt-2 max-w-md mx-auto leading-relaxed">Your Cash On Delivery order has been placed. Our team will send a confirmation message on your WhatsApp shortly.</p>
      </div>

      <div class="bg-white border border-gray-200 p-5 sm:p-6 text-left text-xs space-y-3">
        <div class="flex justify-between border-b border-gray-100 pb-2.5">
          <span class="text-brand-muted uppercase tracking-[0.18em] text-[10px]">Order Number</span>
          <span class="font-semibold tracking-wider">{{ $order->order_code }}</span>
        </div>
        <div class="flex justify-between border-b border-gray-100 pb-2.5 gap-4">
          <span class="text-brand-muted uppercase tracking-[0.18em] text-[10px]">Recipient</span>
          <span class="font-medium text-right">{{ $order->customer_name }}</span>
        </div>
        <div class="flex justify-between border-b border-gray-100 pb-2.5 gap-4">
          <span class="text-brand-muted uppercase tracking-[0.18em] text-[10px] shrink-0">Delivery Address</span>
          <span class="text-right font-light">{{ $order->address }}, {{ $order->area }}, {{ $order->city }}</span>
        </div>

        <div class="divide-y divide-gray-100">
          @foreach ($order->items as $item)
            <div class="py-2.5 flex justify-between gap-4">
              <span class="min-w-0">{{ $item->title }} <span class="text-brand-muted">&middot; {{ $item->stitch_type === 'stitched' ? 'Stitched' : 'Unstitched' }} {{ $item->size }}@if ($item->color_name) &middot; {{ $item->color_name }}@endif &times; {{ $item->quantity }}</span></span>
              <span class="shrink-0">{{ $currency }} {{ number_format($item->line_total) }}</span>
            </div>
          @endforeach
        </div>

        <div class="flex justify-between text-brand-muted border-t border-gray-100 pt-2.5"><span>Subtotal</span><span class="text-brand-black">{{ $currency }} {{ number_format($order->subtotal) }}</span></div>
        <div class="flex justify-between text-brand-muted"><span>Shipping</span><span class="text-brand-black">{{ $order->shipping_fee === 0 ? 'FREE' : $currency.' '.number_format($order->shipping_fee) }}</span></div>
        <div class="flex justify-between pt-1">
          <span class="text-brand-muted uppercase tracking-[0.18em] text-[10px]">Cash Payable On Delivery</span>
          <span class="font-semibold text-sm">{{ $currency }} {{ number_format($order->total) }}</span>
        </div>
      </div>

      <p class="text-[11px] text-brand-muted leading-relaxed">Keep your order number handy &mdash; you can track it any time with this number and the phone or email used at checkout.</p>

      <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
        <a href="{{ route('store.track') }}" class="w-full sm:w-auto border border-brand-black px-7 py-3 text-[10px] tracking-[0.22em] uppercase hover:bg-brand-black hover:text-white transition">Track Order Status</a>
        <a href="{{ route('store.collection') }}" class="w-full sm:w-auto bg-brand-black text-white px-7 py-3 text-[10px] tracking-[0.22em] uppercase hover:bg-brand-charcoal transition">Continue Shopping</a>
      </div>
    </div>
  </div>
@endsection
