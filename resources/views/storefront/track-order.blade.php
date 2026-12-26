@extends('layouts.app', ['title' => 'Track Your Order'])

@php
  $input = 'w-full border-b border-gray-300 focus:border-brand-black py-2.5 text-sm font-light focus:outline-hidden transition-colors bg-transparent';
  $label = 'block text-[10px] tracking-[0.22em] uppercase font-medium text-brand-charcoal mb-1.5';
@endphp

@section('content')
  <section class="max-w-[720px] mx-auto px-4 sm:px-8 py-12 sm:py-20 min-h-[60vh]">
    <div class="text-center mb-10 reveal-up">
      <p class="text-[10px] tracking-[0.3em] uppercase text-brand-gold mb-2">Cash On Delivery</p>
      <h1 class="font-serif text-3xl sm:text-5xl tracking-[0.08em] uppercase font-normal">Track Your Order</h1>
      <p class="text-xs sm:text-sm text-brand-muted font-light mt-3 leading-relaxed">Enter your order number together with the phone number or email used at checkout.</p>
    </div>

    <form method="POST" action="{{ route('store.track.lookup') }}" class="bg-brand-beige/35 border border-gray-200 p-6 sm:p-9 space-y-6" novalidate>
      @csrf
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
          <label for="order_code" class="{{ $label }}">Order Number *</label>
          <input type="text" id="order_code" name="order_code" @invalid('order_code') value="{{ old('order_code') }}" required placeholder="KC-ABC234" autocomplete="off" class="{{ $input }} uppercase">
          <x-storefront.field-error name="order_code" />
        </div>
        <div>
          <label for="contact" class="{{ $label }}">Phone or Email *</label>
          <input type="text" id="contact" name="contact" @invalid('contact') value="{{ old('contact') }}" required placeholder="0300 1234567 or name@example.com" autocomplete="off" class="{{ $input }}">
          <x-storefront.field-error name="contact" />
        </div>
      </div>
      <button type="submit" class="w-full bg-brand-black text-white px-10 py-3.5 text-[11px] tracking-[0.26em] uppercase font-medium hover:bg-brand-charcoal transition">Track Order</button>
    </form>

    @if ($order)
      <div class="mt-8 receipt-animate">@include('partials.storefront.order-status')</div>
    @elseif ($searched ?? false)
      <div role="alert" class="form-alert mt-8">
        No order found. Please check your order number and the phone or email used at checkout, or <a href="{{ route('store.contact') }}" class="underline">contact us</a>.
      </div>
    @endif
  </section>
@endsection
