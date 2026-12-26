{{-- One color on the product form. $i = row key, $row = saved or just submitted values, $images = the product's saved photos. --}}
@php
  $k = "colors.{$i}";
  $n = "colors[{$i}]";
  $hex = $row['hex_code'] ?? '#000000';
  $linked = $images->firstWhere('id', (int) ($row['product_image_id'] ?? 0));
@endphp
<div class="adm-color-row" data-color-row>
  <input type="hidden" name="{{ $n }}[id]" value="{{ $row['id'] ?? '' }}">

  <div class="[grid-area:name]">
    <span class="adm-label sm:hidden">Color name</span>
    <input name="{{ $n }}[name]" @invalid("{$k}.name") class="adm-input" value="{{ $row['name'] ?? '' }}" maxlength="60" placeholder="e.g. Burgundy" aria-label="Color name" data-color-name>
  </div>

  <div class="[grid-area:color]">
    <span class="adm-label sm:hidden">Color</span>
    <div class="flex">
      {{-- Only the hex field is submitted; the picker is a way to fill it. --}}
      <input type="color" value="{{ preg_match('/^#[0-9a-f]{6}$/i', $hex) ? strtolower($hex) : '#000000' }}" class="adm-color-picker" aria-label="Pick color" data-color-picker>
      <input name="{{ $n }}[hex_code]" @invalid("{$k}.hex_code") class="adm-input border-l-0 px-2 uppercase" value="{{ $hex }}" maxlength="7" placeholder="#5C1B2A" spellcheck="false" autocomplete="off" aria-label="Hex code" data-color-hex>
    </div>
  </div>

  <div class="[grid-area:stock]">
    <span class="adm-label sm:hidden">Stock</span>
    <input name="{{ $n }}[stock_qty]" @invalid("{$k}.stock_qty") type="number" min="0" class="adm-input" value="{{ $row['stock_qty'] ?? '' }}" placeholder="Main" aria-label="Stock of this color (blank uses main stock)">
  </div>

  <div class="[grid-area:photo]">
    <span class="adm-label sm:hidden">Photo</span>
    @if ($images->isEmpty())
      <span class="flex h-10 items-center text-xs text-faint">No photos</span>
    @else
      <details class="adm-photo-pick" data-photo-pick>
        <summary aria-label="Linked photo" @if ($errors->has("{$k}.product_image_id")) aria-invalid="true" @endif>
          <img src="{{ $linked?->url }}" alt="" class="h-full w-7 object-cover {{ $linked ? '' : 'hidden' }}" data-photo-thumb>
          <span class="text-xs text-mute {{ $linked ? 'hidden' : '' }}" data-photo-none>None</span>
        </summary>
        <div class="adm-photo-menu" role="radiogroup" aria-label="Linked photo">
          <label class="adm-photo-option text-[10px] text-mute">
            <input type="radio" name="{{ $n }}[product_image_id]" value="" class="sr-only" @checked(! $linked)> None
          </label>
          @foreach ($images as $img)
            <label class="adm-photo-option" title="Photo {{ $loop->iteration }}">
              <input type="radio" name="{{ $n }}[product_image_id]" value="{{ $img->id }}" class="sr-only" aria-label="Photo {{ $loop->iteration }}" data-src="{{ $img->url }}" @checked($linked?->id === $img->id)>
              <img src="{{ $img->url }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover">
              <span class="absolute bottom-0 left-0 bg-ink px-1 text-[9px] leading-4 text-white">{{ $loop->iteration }}</span>
            </label>
          @endforeach
        </div>
      </details>
    @endif
  </div>

  <div class="flex items-stretch gap-1.5 [grid-area:tools]">
    <div class="flex flex-1 gap-1.5 sm:h-10 sm:flex-col sm:gap-0">
      <button type="button" class="adm-color-tool sm:border-b-0" data-color-move="-1" aria-label="Move color up">↑</button>
      <button type="button" class="adm-color-tool" data-color-move="1" aria-label="Move color down">↓</button>
    </div>
    <button type="button" class="adm-color-tool sm:h-10 text-base" data-color-remove aria-label="Remove color">×</button>
  </div>

  @foreach (['name', 'hex_code', 'stock_qty', 'product_image_id'] as $f)
    <x-admin.field-error :name="$k.'.'.$f" class="col-span-full" />
  @endforeach
</div>
