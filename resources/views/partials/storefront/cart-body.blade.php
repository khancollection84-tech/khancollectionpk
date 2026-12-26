{{-- Bag contents + totals. `$cart` is CartService::summary(); every figure is server-derived. All output is escaped. --}}
@php($currency = config('storefront.shipping.currency'))

@if ($cart['lines']->isEmpty())
  <div class="flex-1 overflow-y-auto px-6 py-4">
    <x-storefront.empty-state compact title="Your bag is empty" message="Add a piece to begin your Cash On Delivery order." />
  </div>

  <div class="p-6 border-t border-gray-200 bg-brand-beige/40 shrink-0">
    <button type="button" data-overlay-close class="w-full border border-brand-black py-3 text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-black hover:text-white transition">Continue Shopping</button>
  </div>
@else
  <div class="flex-1 overflow-y-auto px-6 py-2 divide-y divide-gray-100">
    @foreach ($cart['lines'] as $line)
      <div class="py-4 flex gap-3.5 {{ $line->available ? '' : 'opacity-70' }}" data-cart-line="{{ $line->id }}">
        <a href="{{ $line->url ?? '#' }}" class="w-16 h-[88px] bg-brand-beige shrink-0 overflow-hidden">
          @if ($line->image)<img src="{{ $line->image }}" alt="{{ $line->title }}" loading="lazy" decoding="async" class="w-full h-full object-cover">@endif
        </a>
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-2">
            <a href="{{ $line->url ?? '#' }}" class="font-serif text-sm tracking-wide leading-snug hover:text-brand-gold transition">{{ $line->title }}</a>
            <button type="button" data-cart-remove="{{ $line->id }}" aria-label="Remove {{ $line->title }}" class="text-brand-muted hover:text-brand-black transition p-0.5 -mt-0.5 shrink-0">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>
          <p class="text-[10px] tracking-[0.2em] uppercase text-brand-muted mt-0.5">{{ $line->stitch_type === 'stitched' ? 'Stitched' : 'Unstitched' }} &bull; {{ $line->size }}@if ($line->color_name) &bull; {{ $line->color_name }}@endif</p>

          @if ($line->available)
            <div class="mt-2 flex items-center justify-between">
              <div class="flex items-center gap-2.5">
                <button type="button" data-cart-qty="{{ $line->id }}" data-qty="{{ $line->quantity - 1 }}" aria-label="Decrease quantity" class="w-6 h-6 border border-gray-300 text-xs flex items-center justify-center hover:border-brand-black transition">-</button>
                <span class="text-xs w-4 text-center">{{ $line->quantity }}</span>
                <button type="button" data-cart-qty="{{ $line->id }}" data-qty="{{ $line->quantity + 1 }}" aria-label="Increase quantity" @disabled($line->quantity >= $line->max) class="w-6 h-6 border border-gray-300 text-xs flex items-center justify-center hover:border-brand-black transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:border-gray-300">+</button>
              </div>
              <span class="text-xs font-medium">{{ $currency }} {{ number_format($line->line_total) }}</span>
            </div>
            @if ($line->stored_quantity > $line->quantity)
              <p class="text-[10px] text-error mt-1">Quantity reduced to the {{ $line->quantity }} in stock.</p>
            @endif
          @else
            <p class="text-[10.5px] text-error mt-2">{{ $line->needs_color ? 'Now sold by color' : 'No longer available' }} &mdash; please remove it{{ $line->needs_color ? ' and choose one' : '' }}.</p>
          @endif
        </div>
      </div>
    @endforeach
  </div>

  <div class="p-6 border-t border-gray-200 bg-brand-beige/50 space-y-3.5 shrink-0">
    <div class="flex items-center justify-between text-xs">
      <span class="uppercase tracking-[0.2em] text-brand-muted">Subtotal (COD)</span>
      <span class="font-semibold text-sm">{{ $currency }} {{ number_format($cart['subtotal']) }}</span>
    </div>
    @if ($cart['subtotal'] > 0 && $cart['free_remaining'] > 0)
      <p class="text-[10px] text-brand-muted leading-relaxed">Add {{ $currency }} {{ number_format($cart['free_remaining']) }} more for free delivery. Shipping is calculated at checkout.</p>
    @elseif ($cart['subtotal'] > 0)
      <p class="text-[10px] text-brand-gold tracking-wider uppercase">You&rsquo;ve unlocked free delivery</p>
    @endif
    @if ($cart['has_unavailable'])
      <p role="alert" class="text-[10.5px] text-error">Remove unavailable pieces to continue.</p>
      <span class="block w-full text-center bg-brand-black/40 text-white py-3.5 text-[11px] tracking-[0.25em] uppercase font-medium cursor-not-allowed">Proceed To COD Checkout</span>
    @else
      <a href="{{ route('store.checkout') }}" class="block w-full text-center bg-brand-black text-white py-3.5 text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-charcoal transition">Proceed To COD Checkout</a>
    @endif
  </div>
@endif
