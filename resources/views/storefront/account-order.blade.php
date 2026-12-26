@extends('layouts.app', ['title' => 'Order '.$order->order_code])

@section('content')
  <section class="max-w-[820px] mx-auto px-4 sm:px-8 py-12 sm:py-16 min-h-[60vh]">
    <a href="{{ route('store.account') }}" class="text-[10px] tracking-[0.22em] uppercase text-brand-muted hover:text-brand-black transition">&larr; My Account</a>
    <h1 class="font-serif text-3xl sm:text-4xl tracking-[0.08em] uppercase font-normal mt-3 mb-8">Order Details</h1>

    @include('partials.storefront.order-status')

    <div class="mt-6 border border-gray-200 bg-brand-beige/40 p-5 sm:p-6 text-xs leading-relaxed">
      <p class="text-[10px] tracking-[0.22em] uppercase text-brand-muted mb-1">Delivering To</p>
      <p class="font-medium">{{ $order->customer_name }} &middot; {{ $order->phone }}</p>
      <p class="text-brand-muted">{{ $order->address }}, {{ $order->area }}, {{ $order->city }}</p>
    </div>
  </section>
@endsection
