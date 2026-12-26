@extends('layouts.app', ['title' => 'Home', 'transparentHeader' => true])

@php
  $currency = config('storefront.shipping.currency');
  // Slugs below are editorial anchors. They resolve through renames (301 table) and vanish when hidden or deleted.
  $women = $live['women-khaddar'] ?? null;
  $men = $live['wash-and-wear'] ?? null;
  $tabs = ['all' => 'All'];
  if ($women) { $tabs[$women->slug] = $women->name; }
  if ($men) { $tabs[$men->slug] = $men->name; }
  $tabs['sale'] = 'Sale';
  $allUrl = route('store.collection');
  $heroWomen = $women ? route('store.collection', $women->slug) : $allUrl;
  $heroMen = $men ? route('store.collection', $men->slug) : $allUrl;
  $row1 = collect([$women, $men])->filter()->count();
  $row2 = collect([$live['winter'] ?? null, $live['summer'] ?? null, $live['unstitched'] ?? null])->filter()->count();
  $row1Cols = $row1 >= 2 ? 'md:grid-cols-2' : 'md:grid-cols-1';
  $row2Cols = ['', 'sm:grid-cols-1', 'sm:grid-cols-2', 'sm:grid-cols-3'][$row2];
@endphp

@section('content')
  {{-- 1. Full-bleed hero slider (photos in public/images/hero; copy stays live HTML) --}}
  <section class="relative h-[85vh] sm:h-screen w-full overflow-hidden bg-brand-black" data-hero aria-roledescription="carousel" aria-label="Featured collections">
    <div class="hero-slide active absolute inset-0" data-hero-slide>
      <picture class="block w-full h-full">
        <source srcset="{{ asset('images/hero/hero-1.webp') }}" type="image/webp">
        <img src="{{ asset('images/hero/hero-1.jpg') }}" width="2000" height="1125" alt="Model in a cream and maroon vintage floral khaddar three-piece, standing in a sunlit stone courtyard" loading="eager" fetchpriority="high" decoding="async" class="hero-zoom w-full h-full object-cover object-[80%_20%] sm:object-[75%_18%]">
      </picture>
      {{-- Scrim: bottom-up on phones (text sits low), left-to-right on wider screens (text left, model stays bright on the right) --}}
      <div class="absolute inset-0 sm:hidden bg-linear-to-t from-black/75 via-black/25 to-black/10"></div>
      <div class="absolute inset-0 hidden sm:block bg-linear-to-r from-black/75 via-black/35 via-45% to-transparent to-75%"></div>
      <div class="absolute inset-x-0 top-0 h-44 bg-linear-to-b from-black/45 to-transparent" aria-hidden="true"></div>
      <div class="hero-copy absolute inset-0 flex flex-col items-center justify-end pb-16 sm:pb-0 sm:items-start sm:justify-center px-4 sm:pl-24 md:pl-28 lg:pl-32 sm:pr-20 text-center sm:text-left text-white">
        <div class="w-full sm:max-w-xl">
          <p class="text-[10px] sm:text-xs tracking-[0.35em] uppercase mb-3 text-brand-sand">Cash On Delivery Nationwide</p>
          <h1 class="font-serif text-3xl sm:text-5xl lg:text-6xl font-normal tracking-[0.08em] uppercase mb-6 leading-tight">Stitched &amp; Unstitched Luxury</h1>
          <a href="#new-arrivals" class="border border-white bg-white/10 backdrop-blur-[6px] text-white hover:bg-white hover:text-brand-black transition-colors duration-200 px-8 sm:px-9 py-3 sm:py-3.5 text-[10px] sm:text-[11px] tracking-[0.25em] uppercase font-medium">Explore Collection</a>
        </div>
      </div>
    </div>
    <div class="hero-slide absolute inset-0" data-hero-slide>
      <picture class="block w-full h-full">
        <source srcset="{{ asset('images/hero/hero-2.webp') }}" type="image/webp">
        <img src="{{ asset('images/hero/hero-2.jpg') }}" width="2000" height="1125" alt="Model in a black autumn-leaf print khaddar three-piece with a matching dupatta, in a stone arcade" loading="lazy" decoding="async" class="hero-zoom w-full h-full object-cover object-[78%_20%] sm:object-[75%_18%]">
      </picture>
      {{-- Scrim: bottom-up on phones (text sits low), left-to-right on wider screens (text left, model stays bright on the right) --}}
      <div class="absolute inset-0 sm:hidden bg-linear-to-t from-black/75 via-black/25 to-black/10"></div>
      <div class="absolute inset-0 hidden sm:block bg-linear-to-r from-black/75 via-black/35 via-45% to-transparent to-75%"></div>
      <div class="absolute inset-x-0 top-0 h-44 bg-linear-to-b from-black/45 to-transparent" aria-hidden="true"></div>
      <div class="hero-copy absolute inset-0 flex flex-col items-center justify-end pb-16 sm:pb-0 sm:items-start sm:justify-center px-4 sm:pl-24 md:pl-28 lg:pl-32 sm:pr-20 text-center sm:text-left text-white">
        <div class="w-full sm:max-w-xl">
          <p class="text-[10px] sm:text-xs tracking-[0.35em] uppercase mb-3 text-brand-sand">Winter Khaddar '26</p>
          <h2 class="font-serif text-3xl sm:text-5xl lg:text-6xl font-normal tracking-[0.08em] uppercase mb-6 leading-tight">The <span class="whitespace-nowrap">Khaddar 3-Piece</span> Edit</h2>
          <a href="{{ $heroWomen }}" class="border border-white bg-white/10 backdrop-blur-[6px] text-white hover:bg-white hover:text-brand-black transition-colors duration-200 px-8 sm:px-9 py-3 sm:py-3.5 text-[10px] sm:text-[11px] tracking-[0.25em] uppercase font-medium">Shop Khaddar</a>
        </div>
      </div>
    </div>
    {{-- Slide 3 is a women's botanical khaddar photo. When the client sends a gents photo, swap this image and copy back to Men Wash & Wear ($heroMen). --}}
    <div class="hero-slide absolute inset-0" data-hero-slide>
      <picture class="block w-full h-full">
        <source srcset="{{ asset('images/hero/hero-3.webp') }}" type="image/webp">
        <img src="{{ asset('images/hero/hero-3.jpg') }}" width="2000" height="1125" alt="Model in an olive green botanical print khaddar three-piece with a floral dupatta, in a garden courtyard" loading="lazy" decoding="async" class="hero-zoom w-full h-full object-cover object-[80%_20%] sm:object-[75%_18%]">
      </picture>
      {{-- Scrim: bottom-up on phones (text sits low), left-to-right on wider screens (text left, model stays bright on the right) --}}
      <div class="absolute inset-0 sm:hidden bg-linear-to-t from-black/75 via-black/25 to-black/10"></div>
      <div class="absolute inset-0 hidden sm:block bg-linear-to-r from-black/75 via-black/35 via-45% to-transparent to-75%"></div>
      <div class="absolute inset-x-0 top-0 h-44 bg-linear-to-b from-black/45 to-transparent" aria-hidden="true"></div>
      <div class="hero-copy absolute inset-0 flex flex-col items-center justify-end pb-16 sm:pb-0 sm:items-start sm:justify-center px-4 sm:pl-24 md:pl-28 lg:pl-32 sm:pr-20 text-center sm:text-left text-white">
        <div class="w-full sm:max-w-xl">
          <p class="text-[10px] sm:text-xs tracking-[0.35em] uppercase mb-3 text-brand-sand">Botanical Winter Edit</p>
          <h2 class="font-serif text-3xl sm:text-5xl lg:text-6xl font-normal tracking-[0.08em] uppercase mb-6 leading-tight">Earthy Prints, Crafted To Last</h2>
          <a href="{{ $heroWomen }}" class="border border-white bg-white/10 backdrop-blur-[6px] text-white hover:bg-white hover:text-brand-black transition-colors duration-200 px-8 sm:px-9 py-3 sm:py-3.5 text-[10px] sm:text-[11px] tracking-[0.25em] uppercase font-medium">Shop Khaddar</a>
        </div>
      </div>
    </div>

    <button type="button" data-hero-prev aria-label="Previous slide" class="hidden sm:flex absolute left-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 items-center justify-center border border-white/40 bg-black/25 text-white hover:bg-white hover:text-brand-black transition">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
    </button>
    <button type="button" data-hero-next aria-label="Next slide" class="hidden sm:flex absolute right-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 items-center justify-center border border-white/40 bg-black/25 text-white hover:bg-white hover:text-brand-black transition">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
    </button>
    <div class="absolute bottom-6 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2.5">
      @foreach ([1, 2, 3] as $dot)
        <button type="button" data-hero-dot="{{ $loop->index }}" aria-label="Slide {{ $dot }}" class="hero-dot w-7 sm:w-8 h-[2px] transition-all"></button>
      @endforeach
    </div>
  </section>

  {{-- 2. Shop by category (launch categories) --}}
  @if ($row1 + $row2 > 0)
  <section id="categories" class="max-w-[1440px] mx-auto px-4 sm:px-8 py-14 sm:py-24">
    <div class="text-center mb-10 sm:mb-12 reveal-up">
      <p class="text-[11px] tracking-[0.3em] uppercase text-brand-muted mb-2">Curated Edits</p>
      <h2 class="font-serif text-2xl sm:text-4xl tracking-[0.12em] uppercase font-normal">Shop By Category</h2>
    </div>

    @if ($row1 > 0)
    <div class="grid grid-cols-1 {{ $row1Cols }} gap-5 sm:gap-7 mb-5 sm:mb-7">
      @if ($tileA = $live['women-khaddar'] ?? null)
      <a href="{{ route('store.collection', $tileA->slug) }}" class="reveal-up group relative aspect-[4/5] sm:aspect-[5/6] overflow-hidden bg-brand-beige block">
        <img src="{{ asset('images/categories/women-khaddar.webp') }}" width="1200" height="1600" alt="Women Khaddar 3-Piece" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700 ease-out">
        <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 via-35% to-transparent to-65%"></div>
        <div class="absolute bottom-6 sm:bottom-8 left-6 sm:left-8 right-6 sm:right-8 text-white">
          <p class="text-[10px] tracking-[0.3em] uppercase opacity-80 mb-1">Winter Warmth</p>
          <h3 class="font-serif text-2xl sm:text-4xl tracking-[0.1em] uppercase mb-2.5 sm:mb-3">Khaddar 3-Piece</h3>
          <span class="inline-block text-[10px] sm:text-[11px] tracking-[0.25em] uppercase border-b border-white pb-1 group-hover:opacity-80">Shop Now</span>
        </div>
      </a>
      @endif
      @if ($tileB = $live['wash-and-wear'] ?? null)
      <a href="{{ route('store.collection', $tileB->slug) }}" class="reveal-up group relative aspect-[4/5] sm:aspect-[5/6] overflow-hidden bg-brand-beige block" style="transition-delay: 120ms;">
        <img src="{{ asset('images/categories/wash-and-wear.webp') }}" width="1200" height="1500" alt="Men's Wash &amp; Wear" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700 ease-out">
        <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 via-35% to-transparent to-65%"></div>
        <div class="absolute bottom-6 sm:bottom-8 left-6 sm:left-8 right-6 sm:right-8 text-white">
          <p class="text-[10px] tracking-[0.3em] uppercase opacity-80 mb-1">Gents Suiting</p>
          <h3 class="font-serif text-2xl sm:text-4xl tracking-[0.1em] uppercase mb-2.5 sm:mb-3">Wash &amp; Wear</h3>
          <span class="inline-block text-[10px] sm:text-[11px] tracking-[0.25em] uppercase border-b border-white pb-1 group-hover:opacity-80">Shop Now</span>
        </div>
      </a>
      @endif
    </div>
    @endif

    @if ($row2 > 0)
    <div class="grid grid-cols-1 {{ $row2Cols }} gap-5 sm:gap-7">
      @if ($tileC = $live['winter'] ?? null)
      <a href="{{ route('store.collection', $tileC->slug) }}" class="reveal-up group relative aspect-[3/4] overflow-hidden bg-brand-beige block">
        <img src="{{ asset('images/categories/winter-edit.webp') }}" width="1200" height="1600" alt="Winter Edit" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700 ease-out">
        <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 via-35% to-transparent to-65%"></div>
        <div class="absolute bottom-6 left-6 text-white">
          <h3 class="font-serif text-2xl tracking-[0.1em] uppercase mb-2">Winter Edit</h3>
          <span class="text-[10px] tracking-[0.25em] uppercase border-b border-white pb-0.5">Explore</span>
        </div>
      </a>
      @endif
      @if ($tileD = $live['summer'] ?? null)
      <a href="{{ route('store.collection', $tileD->slug) }}" class="reveal-up group relative aspect-[3/4] overflow-hidden bg-brand-beige block" style="transition-delay: 110ms;">
        <img src="{{ asset('images/categories/summer-edit.webp') }}" width="1200" height="1500" alt="Summer Edit" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700 ease-out">
        <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 via-35% to-transparent to-65%"></div>
        <div class="absolute bottom-6 left-6 text-white">
          <h3 class="font-serif text-2xl tracking-[0.1em] uppercase mb-2">Summer Edit</h3>
          <span class="text-[10px] tracking-[0.25em] uppercase border-b border-white pb-0.5">Explore</span>
        </div>
      </a>
      @endif
      @if ($tileE = $live['unstitched'] ?? null)
      <a href="{{ route('store.collection', $tileE->slug) }}" class="reveal-up group relative aspect-[3/4] overflow-hidden bg-brand-beige block" style="transition-delay: 220ms;">
        <img src="{{ asset('images/categories/unstitched.webp') }}" width="1200" height="1600" alt="Unstitched Collection" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-700 ease-out">
        <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/30 via-35% to-transparent to-65%"></div>
        <div class="absolute bottom-6 left-6 text-white">
          <h3 class="font-serif text-2xl tracking-[0.1em] uppercase mb-2">Unstitched</h3>
          <span class="text-[10px] tracking-[0.25em] uppercase border-b border-white pb-0.5">Explore</span>
        </div>
      </a>
      @endif
    </div>
    @endif
  </section>
  @endif

  {{-- 3. New arrivals (server-rendered; tabs only show/hide cards, no JS product data) --}}
  <section id="new-arrivals" class="max-w-[1440px] mx-auto px-4 sm:px-8 py-12 sm:py-20 border-t border-gray-100" data-arrivals>
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 sm:mb-10 gap-5 reveal-up">
      <div>
        <p class="text-[11px] tracking-[0.3em] uppercase text-brand-muted mb-2">Fresh From The Atelier</p>
        <h2 class="font-serif text-2xl sm:text-4xl tracking-[0.12em] uppercase font-normal">New Arrivals</h2>
      </div>
      <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-[10.5px] sm:text-[11px] tracking-[0.2em] uppercase" role="tablist" aria-label="Filter new arrivals">
        @foreach ($tabs as $key => $label)
          <button type="button" role="tab" data-arrivals-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                  @class(['pb-1.5 border-b transition aria-selected:border-brand-black aria-selected:font-semibold aria-selected:text-brand-black', 'border-transparent', 'text-brand-muted hover:text-brand-black' => $key !== 'sale', 'text-brand-crimson hover:opacity-80' => $key === 'sale'])>{{ $label }}</button>
        @endforeach
      </div>
    </div>

    @if ($newArrivals->isEmpty())
      <x-storefront.empty-state />
    @else
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-3.5 gap-y-8 sm:gap-x-7 sm:gap-y-12" data-arrivals-grid>
        @foreach ($newArrivals as $product)
          <x-storefront.product-card :product="$product" :index="$loop->index" />
        @endforeach
      </div>
      <p class="hidden text-center text-xs text-brand-muted py-16" data-arrivals-empty>No products in this view yet.</p>
    @endif

    <div class="text-center mt-12 sm:mt-14 reveal-up">
      <a href="{{ route('store.collection') }}" class="inline-block border border-brand-black px-8 sm:px-10 py-3.5 text-[10.5px] sm:text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-black hover:text-white transition-colors duration-300">View All Collection</a>
    </div>
  </section>

  {{-- 4. Editorial campaign banner --}}
  <section id="lookbook" class="relative py-16 sm:py-36 px-4 bg-brand-beige overflow-hidden my-8 sm:my-10">
    <div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 items-center">
      <div class="lg:col-span-6 relative reveal-up">
        <div class="aspect-[4/5] max-w-lg mx-auto overflow-hidden shadow-xs">
          <img src="{{ asset('images/categories/banner-salon.webp') }}" width="864" height="1152" alt="Khan Collection winter khaddar embroidered 3-piece suit in heritage salon" loading="lazy" decoding="async" class="img-scroll-anim w-full h-full object-cover object-[50%_35%] hover:scale-105 transition-transform duration-700">
        </div>
      </div>
      <div class="lg:col-span-6 text-center lg:text-left lg:pl-8 max-w-xl mx-auto reveal-up" style="transition-delay: 140ms;">
        <p class="text-[11px] tracking-[0.35em] uppercase text-brand-gold mb-3">Bespoke Craftsmanship</p>
        <h2 class="font-serif text-2xl sm:text-5xl tracking-[0.08em] uppercase font-normal leading-tight mb-5 sm:mb-6">The Winter Khaddar Salon</h2>
        <p class="text-xs sm:text-base text-brand-muted leading-relaxed font-light mb-7 sm:mb-8">
          Each ensemble at Khan Collection is chosen for its fabric, finish and fall — crafted to celebrate timeless Pakistani heritage with contemporary grace, delivered to your door with Cash On Delivery.
        </p>
        <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5 sm:gap-4">
          <a href="{{ $heroWomen }}" class="w-full sm:w-auto text-center bg-brand-black text-white px-8 py-3.5 text-[11px] tracking-[0.25em] uppercase hover:bg-brand-charcoal transition">Shop Khaddar 3-Piece</a>
          <a href="{{ $store->whatsapp_url }}" target="_blank" rel="noopener" class="w-full sm:w-auto text-center border border-brand-black px-8 py-3.5 text-[11px] tracking-[0.25em] uppercase hover:bg-brand-black hover:text-white transition">Consult Stylist</a>
        </div>
      </div>
    </div>
  </section>
@endsection
