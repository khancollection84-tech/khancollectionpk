@props([
  'product',
  'index' => 0,
  'compact' => false,   // related-products variant: image, title and price only
  'reveal' => true,
  'eager' => false,     // first row of a collection page: on screen at load, so its photos must not wait for lazy loading
])

@php
  $currency = config('storefront.shipping.currency');
  $variants = $product->active_variants;
  $url = route('store.product', $product->slug);
  $canShop = ! auth()->user()?->is_admin;   // admins preview the storefront; they have no bag or wishlist
  $saved = $canShop && in_array($product->id, app(\App\Services\WishlistService::class)->productIds(), true);
  $buyable = $variants->filter(fn ($v) => $v->stock > 0);
  $hasColors = $product->colors->isNotEmpty();   // sold by color: the choice is made on the product page
  $groups = $product->relationLoaded('categories') ? $product->categories->pluck('slug')->push($product->is_on_sale ? 'sale' : null)->filter()->implode(' ') : null;
@endphp

<article {{ $attributes->class(['product-card group flex flex-col', 'reveal-card' => $reveal]) }}
         style="transition-delay: {{ ($index % 4) * 65 }}ms;"
         @if ($groups !== null) data-groups="{{ $groups }}" @endif>
  {{-- Portrait image frame (primary + hover image swap) --}}
  <div class="relative aspect-[3/4] bg-brand-beige overflow-hidden">
    <a href="{{ $url }}" class="block w-full h-full" aria-label="{{ $product->title }}">
      <img src="{{ $product->primary_image_url }}" alt="{{ $product->title }}" loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager && $index === 0) fetchpriority="high" @endif decoding="async"
           class="product-img-primary w-full h-full object-cover object-center">
      <img src="{{ $product->secondary_image_url }}" alt="" loading="lazy" decoding="async" aria-hidden="true"
           class="product-img-secondary absolute inset-0 w-full h-full object-cover object-center opacity-0">
    </a>

    @unless ($compact)
      @if ($product->badge)
        <span class="absolute top-2.5 left-2.5 bg-white/90 backdrop-blur-xs text-brand-black px-2.5 py-1 text-[9px] tracking-[0.2em] uppercase font-medium pointer-events-none">{{ $product->badge }}</span>
      @endif

      @if ($canShop)
      <button type="button" data-wishlist-toggle data-product-id="{{ $product->id }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="Save {{ $product->title }} to wishlist"
              class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-white/85 backdrop-blur-xs flex items-center justify-center text-brand-black hover:bg-white transition">
        <svg class="w-4 h-4 fill-none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" /></svg>
      </button>

      {{-- Desktop hover quick-add size bar --}}
      <div class="quick-add-bar hidden sm:block absolute inset-x-0 bottom-0 bg-white/95 backdrop-blur-md border-t border-gray-200 p-3">
        @if ($hasColors)
        <a href="{{ $url }}" class="block py-1.5 text-center text-[10px] tracking-[0.2em] uppercase font-medium text-brand-black hover:text-brand-gold transition">{{ $product->has_stock ? 'Choose Color' : 'Sold Out' }}</a>
        @else
        <p class="text-[9px] tracking-[0.22em] uppercase text-brand-muted text-center mb-2">Quick Add</p>
        <div class="flex items-center justify-center gap-1.5 flex-wrap">
          @foreach ($variants as $variant)
            <button type="button" data-add-to-cart data-product-id="{{ $product->id }}" data-stitch="{{ $variant->stitch_type }}" data-size="{{ $variant->size }}" @disabled($variant->stock < 1)
                    class="min-w-[34px] px-2.5 py-1.5 border border-gray-300 text-[10px] tracking-[0.15em] uppercase hover:bg-brand-black hover:text-white hover:border-brand-black transition disabled:opacity-40 disabled:line-through disabled:hover:bg-transparent disabled:hover:text-brand-black disabled:hover:border-gray-300 disabled:cursor-not-allowed">{{ $variant->size }}</button>
          @endforeach
        </div>
        @endif
      </div>
      @endif
    @endunless
  </div>

  {{-- Details --}}
  <div class="{{ $compact ? 'pt-3' : 'pt-3.5 flex-1 flex flex-col justify-between' }}">
    <div>
      <a href="{{ $url }}" class="block font-serif text-base sm:text-lg tracking-[0.03em] text-brand-black hover:text-brand-gold transition leading-snug">{{ $product->title }}</a>
      @unless ($compact)
        <p class="text-[10.5px] sm:text-[11px] text-brand-muted font-light mt-0.5">{{ $product->subtitle }}</p>
      @endunless
    </div>

    <div class="mt-2 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2 text-xs">
        <span class="font-medium tracking-wide">{{ $currency }} {{ number_format($product->price) }}</span>
        @if ($product->is_on_sale)
          <span class="text-brand-muted line-through text-[11px]">{{ $currency }} {{ number_format($product->compare_at_price) }}</span>
        @endif
      </div>

      @unless ($compact || ! $canShop)
        @if ($hasColors && $product->has_stock)
          <a href="{{ $url }}" class="sm:hidden text-[9.5px] tracking-[0.18em] uppercase underline font-medium text-brand-black">Select Color</a>
        @elseif (! $hasColors && $buyable->count() === 1)
          <button type="button" data-add-to-cart data-product-id="{{ $product->id }}" data-stitch="{{ $buyable->first()->stitch_type }}" data-size="{{ $buyable->first()->size }}"
                  class="sm:hidden text-[9.5px] tracking-[0.18em] uppercase underline font-medium text-brand-black">+ Bag</button>
        @elseif (! $hasColors && $buyable->count() > 1)
          <a href="{{ $url }}" class="sm:hidden text-[9.5px] tracking-[0.18em] uppercase underline font-medium text-brand-black">Select Size</a>
        @else
          <span class="sm:hidden text-[9.5px] tracking-[0.18em] uppercase text-brand-muted">Sold Out</span>
        @endif
      @endunless
    </div>
  </div>
</article>
