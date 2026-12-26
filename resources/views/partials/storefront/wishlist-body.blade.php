@php($currency = config('storefront.shipping.currency'))

<div class="flex-1 overflow-y-auto p-6 space-y-5">
  @forelse ($lines as $line)
    <div class="flex gap-4 {{ $line->available ? '' : 'opacity-70' }}">
      <a href="{{ $line->url ?? '#' }}" class="w-20 h-[108px] bg-brand-beige shrink-0 overflow-hidden">
        @if ($line->image)<img src="{{ $line->image }}" alt="{{ $line->title }}" loading="lazy" decoding="async" class="w-full h-full object-cover">@endif
      </a>
      <div class="flex-1 min-w-0 flex flex-col">
        <div class="flex items-start justify-between gap-2">
          <a href="{{ $line->url ?? '#' }}" class="font-serif text-base tracking-wide leading-snug hover:text-brand-gold transition">{{ $line->title }}</a>
          <button type="button" data-wishlist-remove="{{ $line->id }}" aria-label="Remove {{ $line->title }} from wishlist" class="text-brand-muted hover:text-brand-black transition p-0.5 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>
        <p class="text-[10px] tracking-[0.2em] uppercase text-brand-muted mt-0.5">{{ $line->stitch_type === 'stitched' ? 'Stitched' : 'Unstitched' }} &bull; {{ $line->size }}</p>
        <p class="text-xs font-medium mt-1">{{ $currency }} {{ number_format($line->unit_price) }}</p>
        <div class="mt-auto pt-2">
          @if ($line->available)
            <button type="button" data-wishlist-move="{{ $line->id }}" class="text-[10px] tracking-[0.2em] uppercase underline font-medium hover:text-brand-gold transition">Move to bag</button>
          @else
            <span class="text-[10.5px] text-error">Currently unavailable</span>
          @endif
        </div>
      </div>
    </div>
  @empty
    <x-storefront.empty-state compact title="Your wishlist is empty" message="Tap the heart on any piece to save it here." />
  @endforelse
</div>

<div class="p-6 border-t border-gray-200 bg-brand-beige/40 shrink-0">
  <button type="button" data-overlay-close class="w-full border border-brand-black py-3 text-[11px] tracking-[0.25em] uppercase font-medium hover:bg-brand-black hover:text-white transition">Continue Browsing</button>
</div>
