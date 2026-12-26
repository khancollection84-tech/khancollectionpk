{{-- Order summary line items (server-priced). Used by the desktop summary and the mobile collapsible summary. --}}
@foreach ($cart['lines'] as $line)
  <div class="py-3.5 flex items-center gap-3.5 {{ $line->available ? '' : 'opacity-70' }}">
    <div class="relative w-14 h-20 bg-brand-beige shrink-0">
      @if ($line->image)<img src="{{ $line->image }}" alt="{{ $line->title }}" loading="lazy" decoding="async" class="w-full h-full object-cover">@endif
      <span class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-brand-black text-white text-[10px] flex items-center justify-center">{{ $line->stored_quantity }}</span>
    </div>
    <div class="flex-1 min-w-0">
      <h3 class="font-serif text-sm tracking-wide truncate">{{ $line->title }}</h3>
      <p class="text-[10px] tracking-[0.2em] uppercase text-brand-muted mt-0.5">{{ $line->stitch_type === 'stitched' ? 'Stitched' : 'Unstitched' }} &bull; {{ $line->size }}@if ($line->color_name) &bull; {{ $line->color_name }}@endif</p>
      @if ($line->available)
        <div class="flex items-center gap-2.5 mt-1.5">
          <button type="button" data-cart-qty="{{ $line->id }}" data-qty="{{ $line->quantity - 1 }}" aria-label="Decrease quantity" class="w-5 h-5 border border-gray-300 text-[11px] flex items-center justify-center hover:border-brand-black">-</button>
          <span class="text-[11px]">{{ $line->quantity }}</span>
          <button type="button" data-cart-qty="{{ $line->id }}" data-qty="{{ $line->quantity + 1 }}" aria-label="Increase quantity" @disabled($line->quantity >= $line->max) class="w-5 h-5 border border-gray-300 text-[11px] flex items-center justify-center hover:border-brand-black disabled:opacity-40 disabled:cursor-not-allowed">+</button>
        </div>
      @else
        <button type="button" data-cart-remove="{{ $line->id }}" class="mt-1.5 text-[10.5px] text-error underline">{{ $line->needs_color ? 'Now sold by color' : 'No longer available' }} &mdash; remove</button>
      @endif
    </div>
    <div class="text-right shrink-0">
      <p class="text-xs font-medium">{{ $line->available ? config('storefront.shipping.currency').' '.number_format($line->line_total) : '—' }}</p>
    </div>
  </div>
@endforeach
