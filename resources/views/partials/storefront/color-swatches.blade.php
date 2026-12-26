{{-- Circular color swatches (product page, only for a product that has colors). Behaviour: resources/js/storefront/product-colors.js --}}
@php
  $visible = 12;
  $soldOut = fn ($color) => ! $product->colorHasStock($color);
@endphp
<div data-can-buy="{{ $canBuy ? '1' : '0' }}">
  <p class="text-[10px] tracking-[0.24em] uppercase font-semibold text-brand-black mb-3">
    Color: <span data-color-label class="font-normal text-brand-muted ml-1" aria-live="polite">{{ $defaultColor->name }}</span>
  </p>

  <div class="flex flex-wrap gap-3 pl-1" role="group" aria-label="Color">
    @foreach ($colors as $color)
      <button type="button" data-color="{{ $color->id }}" data-name="{{ $color->name }}" data-stock="{{ $color->stock_qty }}" data-out="{{ $soldOut($color) ? '1' : '0' }}"
              data-photo="{{ $images->firstWhere('id', $color->product_image_id)?->url }}" aria-pressed="{{ $color->is($defaultColor) ? 'true' : 'false' }}"
              aria-label="{{ $color->name }}{{ $soldOut($color) ? ', out of stock' : '' }}" title="{{ $color->name }}" style="--swatch: {{ $color->hex_code }}"
              @class(['swatch', 'hidden' => $loop->index >= $visible && ! $color->is($defaultColor)])></button>
    @endforeach
  </div>

  @if ($colors->count() > $visible)
    <button type="button" data-colors-toggle aria-expanded="false" class="mt-3 text-[11px] text-brand-black underline underline-offset-4 hover:text-brand-gold transition">See All Colors</button>
  @endif

  <p data-color-out aria-live="polite" @class(['mt-3 text-[11px] text-brand-muted', 'hidden' => ! $soldOut($defaultColor)])>Out of stock in this color</p>
  <input type="hidden" name="product_color_id" value="{{ $defaultColor->id }}" autocomplete="off" data-color-input>
</div>
