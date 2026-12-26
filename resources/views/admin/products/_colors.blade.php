{{-- Optional colors of a product. Saved with the normal form; `has_color_form` tells the server this section was really on the page. --}}
@php
  $images = $isNew ? collect() : $product->images;
  $rows = old('has_color_form') !== null
      ? array_filter((array) old('colors', []), 'is_array')
      : $product->colors->map(fn ($c) => $c->only('id', 'name', 'hex_code', 'stock_qty', 'product_image_id'))->all();
@endphp
<section class="adm-card adm-card-pad" data-colors data-max="{{ config('admin.max_colors') }}">
  <div class="mb-1 flex items-baseline justify-between gap-3">
    <h2 class="adm-h2">Colors</h2>
    <span class="text-[11px] text-mute" data-color-count></span>
  </div>
  <p class="adm-muted mb-5 leading-relaxed">Optional. Stock left blank uses the sizes above, 0 shows the color as sold out.
    {{ $isNew ? 'To link photos to colors, save the product with its photos first, then link them on this page.' : 'New photos can be linked once they are saved.' }}</p>

  <input type="hidden" name="has_color_form" value="1">
  <div class="adm-color-head hidden" data-color-head aria-hidden="true">
    <span class="adm-label">Color name</span><span class="adm-label">Color</span><span class="adm-label">Stock</span><span class="adm-label">Photo</span>
  </div>
  <div class="space-y-3" data-color-list data-next="{{ $rows === [] ? 0 : max(array_map('intval', array_keys($rows))) + 1 }}">
    @foreach ($rows as $i => $row)
      @include('admin.products._color-row')
    @endforeach
  </div>
  <template data-color-template>@include('admin.products._color-row', ['i' => '__i__', 'row' => []])</template>

  <x-admin.field-error name="colors" />
  <button type="button" class="adm-btn adm-btn-sm mt-4" data-color-add>+ Add Color</button>
</section>
