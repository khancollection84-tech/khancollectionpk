@extends('layouts.app', ['title' => 'Checkout', 'minimalHeader' => true])

@php
  $currency = config('storefront.shipping.currency');
  $input = 'w-full border-b border-gray-300 focus:border-brand-black py-2.5 text-sm font-light focus:outline-hidden transition-colors bg-transparent';
  $label = 'block text-[10px] tracking-[0.22em] uppercase font-medium text-brand-charcoal mb-1.5';
  $section = 'text-[10px] tracking-[0.26em] uppercase font-semibold text-brand-muted border-b border-gray-200 pb-2';
  $value = fn (string $field) => old($field, $prefill[$field] ?? '');
  $empty = $cart['lines']->isEmpty();
  $blocked = $cart['has_unavailable'];
@endphp

@section('content')
  @unless ($empty)
    {{-- Mobile collapsible order summary --}}
    <div class="lg:hidden bg-brand-beige/70 border-b border-gray-200" data-summary>
      <button type="button" data-summary-toggle aria-expanded="false" class="w-full px-4 py-3.5 flex items-center justify-between text-xs">
        <span class="flex items-center gap-2 tracking-[0.18em] uppercase font-medium">
          <span data-summary-label>Show Order Summary</span>
          <svg data-summary-chevron class="w-3.5 h-3.5 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
        </span>
        <span class="font-semibold text-sm">{{ $currency }} {{ number_format($cart['total']) }}</span>
      </button>
      <div data-summary-body class="summary-drawer-body px-4">
        <div class="divide-y divide-gray-200/80 border-t border-gray-200/80 py-2">@include('partials.storefront.checkout-lines')</div>
      </div>
    </div>
  @endunless

  <div class="max-w-[1320px] mx-auto px-4 sm:px-8 py-8 sm:py-14 min-h-[65vh]" data-checkout-page>

    @if ($empty)
      <div class="py-20 text-center max-w-md mx-auto space-y-4 reveal-up">
        <p class="text-[10px] tracking-[0.3em] uppercase text-brand-muted">Shopping Bag</p>
        <h1 class="font-serif text-3xl sm:text-4xl tracking-[0.08em] uppercase font-normal">Your Bag Is Empty</h1>
        <p class="text-xs sm:text-sm text-brand-muted font-light leading-relaxed">Add your preferred ensembles to your shopping bag to place a Cash On Delivery order anywhere in Pakistan.</p>
        <div class="pt-3">
          <a href="{{ route('store.collection') }}" class="inline-block bg-brand-black text-white px-9 py-3.5 text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-charcoal transition">Explore Collections</a>
        </div>
      </div>
    @else
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">

        {{-- LEFT: delivery details --}}
        <div class="lg:col-span-7 reveal-up">
          <div class="mb-7">
            <p class="text-[10px] tracking-[0.3em] uppercase text-brand-muted mb-1">Step 1 of 1 &bull; Express COD</p>
            <h1 class="font-serif text-2xl sm:text-4xl tracking-[0.08em] uppercase font-normal">Delivery Details</h1>
          </div>

          @error('cart')
            <div role="alert" class="form-alert mb-6">{{ $message }}</div>
          @enderror
          @if ($blocked)
            <div role="alert" class="form-alert mb-6">Some pieces in your bag are no longer available. Remove them in the summary to continue.</div>
          @endif

          <form method="POST" action="{{ route('store.checkout.place') }}" class="space-y-6" data-checkout-form novalidate>
            @csrf

            <div class="space-y-5">
              <h2 class="{{ $section }}">Contact Information</h2>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                  <label for="customer_name" class="{{ $label }}">Full Name *</label>
                  <input type="text" id="customer_name" name="customer_name" @invalid('customer_name') value="{{ $value('customer_name') }}" required autocomplete="name" placeholder="Enter your full name" class="{{ $input }}">
                  <x-storefront.field-error name="customer_name" />
                </div>
                <div>
                  <label for="phone" class="{{ $label }}">Mobile / WhatsApp Number *</label>
                  <input type="tel" id="phone" name="phone" @invalid('phone') value="{{ $value('phone') }}" required autocomplete="tel" inputmode="tel" placeholder="0300 1234567" class="{{ $input }}">
                  <x-storefront.field-error name="phone" />
                </div>
              </div>
              <div>
                <label for="email" class="{{ $label }}">Email Address (Optional &mdash; For Order Updates)</label>
                <input type="email" id="email" name="email" @invalid('email') value="{{ $value('email') }}" autocomplete="email" placeholder="name@example.com" class="{{ $input }}">
                <x-storefront.field-error name="email" />
              </div>
            </div>

            <div class="space-y-5 pt-3">
              <h2 class="{{ $section }}">Shipping Address (Pakistan)</h2>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                  <label for="city" class="{{ $label }}">City *</label>
                  <select id="city" name="city" @invalid('city') required class="{{ $input }}">
                    <option value="">Select City</option>
                    @foreach (config('storefront.cities') as $city)
                      <option value="{{ $city }}" @selected($value('city') === $city)>{{ $city === 'Other City' ? 'Other City (Pakistan)' : $city }}</option>
                    @endforeach
                  </select>
                  <x-storefront.field-error name="city" />
                </div>
                <div>
                  <label for="area" class="{{ $label }}">Area / Sector / Town *</label>
                  <input type="text" id="area" name="area" @invalid('area') value="{{ $value('area') }}" required placeholder="e.g. DHA Phase 6 / Gulberg III" class="{{ $input }}">
                  <x-storefront.field-error name="area" />
                </div>
              </div>
              <div>
                <label for="address" class="{{ $label }}">Complete Street Address &amp; House No. *</label>
                <input type="text" id="address" name="address" @invalid('address') value="{{ $value('address') }}" required autocomplete="street-address" placeholder="House / Flat No., Street, Landmark" class="{{ $input }}">
                <x-storefront.field-error name="address" />
              </div>
              <div>
                <label for="notes" class="{{ $label }}">Order Notes (Optional)</label>
                <input type="text" id="notes" name="notes" @invalid('notes') value="{{ old('notes') }}" maxlength="500" placeholder="Delivery timing preference or a note for our team..." class="{{ $input }}">
                <x-storefront.field-error name="notes" />
              </div>
            </div>

            <div class="pt-3 space-y-3">
              <h2 class="{{ $section }}">Payment Method</h2>
              <div class="border border-brand-black bg-brand-beige/45 p-4 sm:p-5 flex items-start gap-3.5">
                <span class="mt-0.5 w-4 h-4 rounded-full border-4 border-brand-black bg-white shrink-0"></span>
                <div>
                  <p class="text-xs tracking-[0.2em] uppercase font-semibold text-brand-black">Cash On Delivery (COD)</p>
                  <p class="text-xs text-brand-muted font-light mt-1 leading-relaxed">Pay in cash to the courier rider upon receiving your parcel at your doorstep. No advance payment required.</p>
                </div>
              </div>
            </div>

            <div class="pt-2">
              <button type="submit" data-checkout-submit @disabled($blocked)
                      class="w-full bg-brand-black text-white py-4 text-[11px] tracking-[0.26em] uppercase font-medium hover:bg-brand-charcoal transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed">
                Complete COD Order &bull; {{ $currency }} {{ number_format($cart['total']) }}
              </button>
            </div>
          </form>
        </div>

        {{-- RIGHT: sticky order summary (server-calculated) --}}
        <aside class="lg:col-span-5 lg:sticky lg:top-28 bg-brand-beige/45 border border-gray-200 p-6 sm:p-8 reveal-up" style="transition-delay: 110ms;">
          <div class="flex items-center justify-between border-b border-gray-200 pb-4 mb-4">
            <h2 class="text-xs tracking-[0.24em] uppercase font-semibold">Order Summary</h2>
            <span class="text-[10px] tracking-[0.2em] uppercase text-brand-muted">{{ $cart['count'] }} {{ $cart['count'] === 1 ? 'Item' : 'Items' }}</span>
          </div>

          <div class="divide-y divide-gray-200 max-h-[360px] overflow-y-auto pr-1">@include('partials.storefront.checkout-lines')</div>

          <div class="border-t border-gray-200 pt-4 mt-4 space-y-2.5 text-xs">
            <div class="flex justify-between text-brand-muted"><span>Subtotal</span><span class="text-brand-black">{{ $currency }} {{ number_format($cart['subtotal']) }}</span></div>
            <div class="flex justify-between text-brand-muted"><span>Nationwide COD Shipping</span><span class="text-brand-black">{{ $cart['shipping'] === 0 ? 'FREE' : $currency.' '.number_format($cart['shipping']) }}</span></div>
            @if ($cart['free_remaining'] > 0)
              <p class="text-[10.5px] text-brand-muted">Add {{ $currency }} {{ number_format($cart['free_remaining']) }} more for free shipping (orders of {{ $currency }} {{ number_format($cart['threshold']) }} and above).</p>
            @endif
            <div class="border-t border-gray-200 pt-3 mt-3 flex justify-between items-baseline">
              <span class="text-xs tracking-[0.22em] uppercase font-semibold">Total Payable (COD)</span>
              <span class="font-serif text-2xl font-semibold">{{ $currency }} {{ number_format($cart['total']) }}</span>
            </div>
          </div>
        </aside>
      </div>
    @endif
  </div>
@endsection
