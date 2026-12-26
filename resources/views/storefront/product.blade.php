@extends('layouts.app', ['title' => $product->title, 'activeTab' => $activeTab])

@php
  $currency = config('storefront.shipping.currency');
  $variants = $product->active_variants;
  $stitchTypes = $variants->pluck('stitch_type')->unique()->values();
  $colors = $product->colors;   // empty = not sold by color: nothing below changes
  $defaultColor = $colors->first(fn ($c) => $product->colorHasStock($c)) ?? $colors->first();
  $defaultVariant = $variants->firstWhere(fn ($v) => $v->availableIn($defaultColor) > 0) ?? $variants->first();
  $lowStock = config('storefront.low_stock_threshold');
  $wishlist = app(\App\Services\WishlistService::class);
  $canBuy = $product->has_stock && ! $isAdmin;   // admins see the page exactly as shoppers do, with the buying buttons switched off
  $images = $product->images;
  $primaryImage = $images->firstWhere('id', $defaultColor?->product_image_id) ?? $images->first();
  $typeLabel = fn (string $type) => $type === 'stitched' ? 'Stitched' : 'Unstitched';
  $categoryLabel = $category?->name ?? 'Collections';
  $categoryUrl = $category ? route('store.collection', $category->slug) : route('store.collection');
  $accordion = 'w-full py-4 flex items-center justify-between text-left text-[11px] tracking-[0.22em] uppercase font-medium hover:opacity-70 transition';
@endphp

@section('content')
  {{-- Breadcrumb bar --}}
  <div class="border-b border-gray-200 bg-brand-beige/25">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 py-3 flex items-center justify-between text-[10px] tracking-[0.22em] uppercase text-brand-muted">
      <nav aria-label="Breadcrumb" class="min-w-0 leading-relaxed">
        <a href="{{ route('store.home') }}" class="hover:text-brand-black transition">Home</a>
        <span class="mx-2">/</span>
        @forelse ($trail as $step)
          <a href="{{ route('store.collection', $step->slug) }}" class="hover:text-brand-black transition">{{ $step->name }}</a>
          <span class="mx-2">/</span>
        @empty
          <a href="{{ route('store.collection') }}" class="hover:text-brand-black transition">Collections</a>
          <span class="mx-2">/</span>
        @endforelse
        <span class="text-brand-black">{{ $product->title }}</span>
      </nav>
      <span class="hidden sm:inline text-brand-muted">SKU: {{ $product->sku }}</span>
    </div>
  </div>

  <div class="max-w-[1440px] mx-auto px-4 sm:px-8 py-6 sm:py-12" data-product-page data-product-id="{{ $product->id }}" data-checkout-url="{{ route('store.checkout') }}"
       data-low-stock="{{ $lowStock }}" data-base-price="{{ $product->price }}" data-currency="{{ $currency }}">
    @if ($isAdmin && ! $product->is_active)
      <p class="mb-5"><span class="inline-block bg-brand-sand text-brand-black px-2.5 py-1 text-[10px] tracking-[0.08em] font-medium">HIDDEN / DRAFT &mdash; Only visible to admins</span></p>
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-start">

      {{-- LEFT: editorial gallery --}}
      <div class="lg:col-span-7 flex flex-col-reverse sm:flex-row gap-3 sm:gap-4">
        @if ($images->count() > 1)
          <div class="flex sm:flex-col gap-2.5 sm:w-20 shrink-0 overflow-x-auto no-scrollbar" role="group" aria-label="Product photos">
            @foreach ($images as $image)
              <button type="button" data-gallery-thumb data-src="{{ $image->url }}" data-alt="{{ $image->alt }}" aria-label="View photo {{ $loop->iteration }}"
                      @class(['w-16 sm:w-full aspect-[3/4] shrink-0 overflow-hidden border transition-all', 'border-brand-black opacity-100' => $image->is($primaryImage), 'border-transparent opacity-60 hover:opacity-100' => ! $image->is($primaryImage)])>
                <img src="{{ $image->url }}" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
              </button>
            @endforeach
          </div>
        @endif

        <div class="main-img-wrap relative flex-1 aspect-[3/4] bg-brand-beige overflow-hidden cursor-zoom-in group" data-lightbox-open role="button" tabindex="0" aria-label="Zoom product photo">
          <img id="main-product-img" src="{{ $primaryImage?->url }}" alt="{{ $primaryImage?->alt ?? $product->title }}" loading="eager" fetchpriority="high" decoding="async" class="w-full h-full object-cover object-center">

          @if ($product->badge)
            <span class="absolute top-3.5 left-3.5 bg-white/90 backdrop-blur-xs text-brand-black px-3 py-1 text-[9px] tracking-[0.22em] uppercase font-medium">{{ $product->badge }}</span>
          @endif

          <span class="absolute bottom-3.5 right-3.5 bg-white/85 backdrop-blur-xs text-brand-black p-2 rounded-full opacity-80 group-hover:opacity-100 transition" aria-hidden="true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6" /></svg>
          </span>
        </div>
      </div>

      {{-- RIGHT: sticky purchase panel --}}
      <div class="lg:col-span-5 lg:sticky lg:top-28 space-y-6">
        <div class="border-b border-gray-200 pb-5">
          <p class="text-[10px] tracking-[0.28em] uppercase text-brand-gold mb-1.5">
            {{ $product->fabric ?? 'Luxury Pret' }} &bull; {{ $stitchTypes->map($typeLabel)->implode(' / ') }}
          </p>
          <h1 class="font-serif text-2xl sm:text-4xl tracking-[0.04em] font-normal text-brand-black leading-tight">{{ $product->title }}</h1>
          <p class="text-xs text-brand-muted font-light mt-1.5">{{ $product->subtitle }}</p>

          <div class="mt-4 flex items-baseline gap-3">
            <span id="product-price" class="text-lg sm:text-xl font-medium tracking-wide text-brand-black">{{ $currency }} {{ number_format($product->price + ($defaultVariant?->price_delta ?? 0)) }}</span>
            @if ($product->is_on_sale)
              <span class="text-xs text-brand-muted line-through">{{ $currency }} {{ number_format($product->compare_at_price) }}</span>
            @endif
          </div>
        </div>

        @if ($colors->isNotEmpty())
          @include('partials.storefront.color-swatches')
        @endif

        {{-- Stitch type (only when the product is sold both ways) + size --}}
        @if ($variants->isNotEmpty())
          @if ($stitchTypes->count() > 1)
            <div>
              <span class="block text-[10px] tracking-[0.24em] uppercase font-semibold text-brand-black mb-3">Type</span>
              <div class="grid grid-cols-2 gap-2.5" role="group" aria-label="Stitch type">
                @foreach ($stitchTypes as $type)
                  <button type="button" data-stitch-option="{{ $type }}" aria-pressed="{{ $defaultVariant->stitch_type === $type ? 'true' : 'false' }}"
                          class="py-2.5 text-xs tracking-wider uppercase border transition-all aria-pressed:bg-brand-black aria-pressed:text-white aria-pressed:border-brand-black border-gray-300 hover:border-brand-black">{{ $typeLabel($type) }}</button>
                @endforeach
              </div>
            </div>
          @endif

          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="text-[10px] tracking-[0.24em] uppercase font-semibold text-brand-black">
                Select Size: <span id="selected-size-label" class="font-normal text-brand-muted ml-1">{{ $defaultVariant->size }}</span>
              </span>
              <span id="stock-note" class="text-[10px] tracking-[0.18em] uppercase text-brand-muted" aria-live="polite"></span>
            </div>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Size">
              @foreach ($variants as $variant)
                <button type="button" data-variant data-variant-id="{{ $variant->id }}" data-stitch="{{ $variant->stitch_type }}" data-size="{{ $variant->size }}"
                        data-stock="{{ $variant->stock }}" data-price-delta="{{ $variant->price_delta }}" data-wishlisted="{{ ! $isAdmin && $wishlist->has($product->id, $variant->stitch_type, $variant->size) ? '1' : '0' }}"
                        aria-pressed="{{ $variant->id === $defaultVariant->id ? 'true' : 'false' }}" @disabled(! $defaultColor?->has_own_stock && $variant->stock < 1)
                        @class(['min-w-[46px] px-3.5 py-2.5 text-[11px] tracking-[0.2em] uppercase border transition-all', 'bg-white text-brand-black border-gray-300 hover:border-brand-black', 'aria-pressed:bg-brand-black aria-pressed:text-white aria-pressed:border-brand-black aria-pressed:font-medium', 'disabled:opacity-40 disabled:line-through disabled:cursor-not-allowed disabled:hover:border-gray-300', 'hidden' => $variant->stitch_type !== $defaultVariant->stitch_type])>{{ $variant->size }}</button>
              @endforeach
            </div>
          </div>
        @endif

        {{-- Quantity + Add to Bag + Wishlist --}}
        <div id="primary-cta-block" class="space-y-3 pt-1">
          <div class="flex items-stretch gap-3">
            <div class="flex items-center border border-gray-300 h-12 px-2 shrink-0">
              <button type="button" data-qty-step="-1" aria-label="Decrease quantity" class="w-8 h-full text-sm hover:opacity-60 transition">-</button>
              <span id="detail-qty" class="w-8 text-center text-xs font-medium" aria-live="polite">1</span>
              <button type="button" data-qty-step="1" aria-label="Increase quantity" class="w-8 h-full text-sm hover:opacity-60 transition">+</button>
            </div>
            <button type="button" data-add-to-cart @disabled(! $canBuy)
                    class="flex-1 h-12 bg-brand-black text-white text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-charcoal transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed">{{ $product->has_stock ? 'Add To Bag' : 'Sold Out' }}</button>
            <button type="button" data-wishlist-toggle data-product-id="{{ $product->id }}" @disabled($isAdmin) aria-pressed="{{ ! $isAdmin && $defaultVariant && $wishlist->has($product->id, $defaultVariant->stitch_type, $defaultVariant->size) ? 'true' : 'false' }}" aria-label="Save to wishlist"
                    class="w-12 h-12 border border-gray-300 flex items-center justify-center hover:border-brand-black transition shrink-0 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:border-gray-300">
              <svg class="w-5 h-5 fill-none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" /></svg>
            </button>
          </div>
          <button type="button" data-add-to-cart data-buy-now @disabled(! $canBuy)
                  class="w-full h-12 border border-brand-black text-brand-black text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-black hover:text-white transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed">Order Now &bull; Cash On Delivery</button>
          @if ($isAdmin)
            <p class="text-[11px] text-brand-muted leading-relaxed">Preview only: {{ \App\Http\Middleware\KeepAdminsOut::MESSAGE }}</p>
          @else
            <p id="product-error" role="alert" class="field-error hidden"></p>
          @endif
          <p class="text-[11px] text-brand-muted leading-relaxed">Products and colour may vary a little from pictures</p>
        </div>

        {{-- Accordion --}}
        <div class="divide-y divide-gray-200 border-y border-gray-200 pt-1">
          <div>
            <button type="button" data-accordion-toggle aria-expanded="true" class="{{ $accordion }}"><span>Ensemble Details &amp; Fabric</span><span class="acc-icon rotated text-base font-light leading-none" aria-hidden="true">+</span></button>
            <div class="acc-body open text-xs text-brand-muted font-light leading-relaxed">{{ $product->description }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- You may also like --}}
    @if ($related->isNotEmpty())
      <section class="mt-20 sm:mt-28 pt-14 border-t border-gray-200 reveal-up">
        <div class="text-center mb-10">
          <p class="text-[10px] tracking-[0.3em] uppercase text-brand-muted mb-2">Curated For You</p>
          <h2 class="font-serif text-2xl sm:text-4xl tracking-[0.1em] uppercase font-normal">You May Also Like</h2>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-3.5 gap-y-8 sm:gap-x-6 sm:gap-y-10">
          @foreach ($related as $item)
            <x-storefront.product-card :product="$item" compact :reveal="false" />
          @endforeach
        </div>
      </section>
    @endif
  </div>

  {{-- Mobile sticky add-to-bag bar --}}
  <div id="mobile-sticky-bar" class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-gray-200 px-4 py-2.5 flex items-center justify-between gap-3 translate-y-full transition-transform duration-300">
    <div class="min-w-0">
      <p class="font-serif text-sm truncate">{{ $product->title }}</p>
      <p id="sticky-bar-price" class="text-xs font-medium">{{ $currency }} {{ number_format($product->price + ($defaultVariant?->price_delta ?? 0)) }}</p>
    </div>
    <button type="button" data-add-to-cart @disabled(! $canBuy) class="bg-brand-black text-white px-5 py-2.5 text-[10px] tracking-[0.22em] uppercase font-medium shrink-0 disabled:opacity-50">+ Add To Bag</button>
  </div>

  {{-- Fullscreen zoom lightbox --}}
  <div id="lightbox" class="lightbox fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" role="dialog" aria-modal="true" aria-label="Zoomed product photo" aria-hidden="true">
    <button type="button" data-overlay-close aria-label="Close zoom" class="absolute top-5 right-5 text-white/80 hover:text-white p-2">
      <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
    </button>
    <img id="lightbox-img" alt="" class="max-h-[88vh] max-w-[92vw] object-contain">
  </div>
@endsection
