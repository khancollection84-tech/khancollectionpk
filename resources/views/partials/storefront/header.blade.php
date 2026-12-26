@php
  $transparent = (bool) ($transparentHeader ?? false);
  $minimal = (bool) ($minimalHeader ?? false);
  $headerBase = $transparent ? 'z-40' : 'sticky top-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md';
@endphp

<header class="site-header {{ $headerBase }} text-brand-black border-b border-gray-200" @if ($transparent) data-transparent="true" @endif>

  @if ($minimal)
    {{-- Checkout: focused header, no menu / tabs --}}
    <div class="max-w-[1320px] mx-auto px-4 sm:px-8 h-14 sm:h-20 flex items-center justify-between gap-2">
      <a href="{{ route('store.collection') }}" class="flex items-center gap-2 text-[10px] sm:text-[11px] tracking-[0.22em] uppercase text-brand-muted hover:text-brand-black transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
        <span class="hidden sm:inline">Continue Shopping</span>
        <span class="sm:hidden">Shop</span>
      </a>

      <a href="{{ route('store.home') }}" class="shrink-0" aria-label="KHAN COLLECTION Home">
        @include('partials.storefront._logo')
      </a>

      <div class="flex items-center gap-1.5 text-[9.5px] sm:text-[10px] tracking-[0.2em] uppercase text-brand-muted">
        <svg class="w-3.5 h-3.5 text-brand-black shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
        <span class="hidden sm:inline">Secure COD</span>
      </div>
    </div>
  @else
    <div class="max-w-[1440px] mx-auto px-3 sm:px-8">
      <div class="h-14 sm:h-20 flex items-center justify-between gap-1 sm:gap-2">

        {{-- Left: menu drawer trigger + search --}}
        <div class="flex items-center gap-3 sm:gap-6 flex-1 min-w-0">
          <button type="button" data-drawer-open="menu-drawer" aria-label="Open menu" aria-controls="menu-drawer" class="p-1.5 -ml-1.5 hover:opacity-70 transition shrink-0">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
          </button>

          <button type="button" data-search-open aria-label="Search products" aria-controls="search-overlay" class="group flex items-center gap-2.5 sm:border-b sm:border-current/35 sm:hover:border-current sm:pb-1.5 sm:pr-8 transition-all">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            <span class="hidden md:inline text-[11px] tracking-[0.16em] opacity-75 group-hover:opacity-100">Search outfits...</span>
          </button>
        </div>

        {{-- Center: wordmark --}}
        <div class="text-center shrink-0 px-1">
          <a href="{{ route('store.home') }}" class="inline-block" aria-label="KHAN COLLECTION Home">
            @include('partials.storefront._logo')
          </a>
        </div>

        {{-- Right: account, wishlist, bag --}}
        <div class="flex items-center justify-end gap-2.5 sm:gap-5 flex-1 min-w-0">
          <a href="{{ $isAdmin ? route('admin.dashboard') : route('store.account') }}" aria-label="{{ $isAdmin ? 'Admin Panel' : 'Account' }}" @if ($isAdmin) title="Admin Panel" @endif class="{{ $isAdmin ? 'block' : 'hidden sm:block' }} hover:opacity-70 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>
          </a>

          @unless ($isAdmin)
          <button type="button" data-drawer-open="wishlist-drawer" aria-label="Open wishlist" aria-controls="wishlist-drawer" class="flex items-center gap-0.5 sm:gap-1 hover:opacity-70 transition">
            <svg class="w-[18px] h-[18px] sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" /></svg>
            <span data-wishlist-count class="text-[10px] sm:text-[11px] font-medium tracking-wider">({{ $wishlistCount }})</span>
          </button>

          <button type="button" data-drawer-open="cart-drawer" aria-label="Open shopping bag" aria-controls="cart-drawer" class="flex items-center gap-0.5 sm:gap-1 hover:opacity-70 transition">
            <svg class="w-[18px] h-[18px] sm:w-5 sm:h-5" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" /></svg>
            <span data-cart-count class="text-[10px] sm:text-[11px] font-medium tracking-wider">({{ $cartCount }})</span>
          </button>
          @endunless
        </div>
      </div>
    </div>

    @include('partials.storefront.nav-tabs')
  @endif
</header>
