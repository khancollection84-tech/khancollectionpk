@props([
  'title' => 'No products to show',
  'message' => 'New arrivals for this collection will be updated soon. Explore our available Women\'s Khaddar 3-Piece and Men\'s Wash & Wear suits.',
  'compact' => false,
  'ctaLabel' => null,
  'ctaHref' => null,
  'resetHref' => null,
])

{{-- Luxury empty state. Compact = drawers; full = collection grid (with optional reset + CTA). --}}
<div {{ $attributes->class(['text-center', 'py-10' => $compact, 'py-24 space-y-4' => ! $compact]) }}>
  <div class="mx-auto w-12 h-12 rounded-full border border-gray-300 flex items-center justify-center text-brand-muted">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" /></svg>
  </div>
  <h2 @class(['font-serif text-brand-black', 'text-lg tracking-[0.1em] uppercase mt-4' => $compact, 'text-2xl sm:text-4xl tracking-[0.06em] font-normal' => ! $compact])>{{ $title }}</h2>
  <p class="text-xs sm:text-sm text-brand-muted font-light max-w-md mx-auto {{ $compact ? 'mt-2' : '' }}">{{ $message }}</p>

  @if (! $compact && ($resetHref || ($ctaLabel && $ctaHref)))
    <div class="pt-3 flex items-center justify-center gap-3 flex-wrap">
      @if ($resetHref)
        <a href="{{ $resetHref }}" class="border border-brand-black text-brand-black px-6 py-3 text-[10px] tracking-[0.22em] uppercase hover:bg-gray-100 transition">Reset Filters</a>
      @endif
      @if ($ctaLabel && $ctaHref)
        <a href="{{ $ctaHref }}" class="bg-brand-black text-white px-7 py-3 text-[10px] tracking-[0.24em] uppercase hover:bg-brand-charcoal transition">{{ $ctaLabel }}</a>
      @endif
    </div>
  @endif
</div>
