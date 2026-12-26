@extends('layouts.admin')
@php
  $isNew = ! $product->exists;
  $field = fn (string $key, $default = null) => old($key, $default);
  $existingCount = $isNew ? 0 : $product->images->count();
@endphp
@section('title', $isNew ? 'New Product' : 'Edit Product')

@section('content')
  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
      <a href="{{ route('admin.products.index') }}" class="text-[11px] tracking-[0.18em] text-mute uppercase hover:text-ink">← Products</a>
      <h1 class="adm-h1 mt-1">{{ $isNew ? 'New Product' : $product->title }}</h1>
    </div>
    @unless ($isNew)
      <a href="{{ route('store.product', $product->slug) }}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm">View on Storefront ↗</a>
    @endunless
  </div>

  <form id="product-form" method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('admin.products.store') : route('admin.products.update', $product) }}" class="grid gap-6 lg:grid-cols-3" novalidate>
    @csrf
    @unless ($isNew) @method('PUT') @endunless

    <div class="space-y-6 lg:col-span-2">
      <section class="adm-card adm-card-pad space-y-5">
        <h2 class="adm-h2">Details</h2>

        <div class="grid gap-5 sm:grid-cols-3">
          <div class="sm:col-span-2">
            <label class="adm-label" for="title">Title</label>
            <input id="title" name="title" @invalid('title') class="adm-input" value="{{ $field('title', $product->title) }}" required maxlength="160">
            <x-admin.field-error name="title" />
          </div>
          <div>
            <label class="adm-label" for="sku">SKU</label>
            <input id="sku" name="sku" @invalid('sku') class="adm-input" value="{{ $field('sku', $product->sku) }}" required maxlength="40">
            <x-admin.field-error name="sku" />
          </div>
        </div>

        <div>
          <label class="adm-label" for="subtitle">Subtitle</label>
          <input id="subtitle" name="subtitle" @invalid('subtitle') class="adm-input" value="{{ $field('subtitle', $product->subtitle) }}" maxlength="200">
          <x-admin.field-error name="subtitle" />
        </div>

        <div>
          <label class="adm-label" for="description">Description</label>
          <textarea id="description" name="description" @invalid('description') rows="5" class="adm-input" maxlength="5000">{{ $field('description', $product->description) }}</textarea>
          <x-admin.field-error name="description" />
        </div>

        <div class="grid gap-5 sm:grid-cols-4">
          <div>
            <label class="adm-label" for="price">Price (PKR)</label>
            <input id="price" name="price" @invalid('price') type="number" min="1" class="adm-input" value="{{ $field('price', $product->price) }}" required>
            <x-admin.field-error name="price" />
          </div>
          <div>
            <label class="adm-label" for="compare_at_price">Compare-at</label>
            <input id="compare_at_price" name="compare_at_price" @invalid('compare_at_price') type="number" min="0" class="adm-input" value="{{ $field('compare_at_price', $product->compare_at_price) }}">
            <x-admin.field-error name="compare_at_price" />
          </div>
          <div>
            <label class="adm-label" for="fabric">Fabric</label>
            <input id="fabric" name="fabric" @invalid('fabric') class="adm-input" value="{{ $field('fabric', $product->fabric) }}" maxlength="60">
            <x-admin.field-error name="fabric" />
          </div>
          <div>
            <label class="adm-label" for="badge">Badge</label>
            <input id="badge" name="badge" @invalid('badge') class="adm-input" value="{{ $field('badge', $product->badge) }}" maxlength="40" placeholder="e.g. New">
            <x-admin.field-error name="badge" />
          </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
          <div>
            <label class="adm-label" for="sort_order">Sort order</label>
            <input id="sort_order" name="sort_order" @invalid('sort_order') type="number" min="0" class="adm-input" value="{{ $field('sort_order', $product->sort_order) }}">
            <x-admin.field-error name="sort_order" />
          </div>
          <label class="flex items-end gap-2 pb-2.5 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="accent-ink" @checked($field('is_active', $product->is_active))> Visible on storefront
          </label>
        </div>
      </section>

      <section class="adm-card adm-card-pad">
        <h2 class="adm-h2 mb-1">Sizes &amp; Stock</h2>
        <p class="adm-muted mb-5">Stitched sizes XS–XL, or a single Unstitched option. Disabled sizes are hidden from the storefront; history is kept.</p>

        <div class="space-y-2">
          <div class="hidden grid-cols-[90px_1fr_110px_110px] gap-3 px-1 sm:grid">
            <span class="adm-label">Size</span><span class="adm-label">SKU (optional)</span><span class="adm-label">Stock</span><span class="adm-label">Extra PKR</span>
          </div>

          @foreach (['stitched' => config('admin.sizes'), 'unstitched' => ['Unstitched']] as $stitch => $sizes)
            @foreach ($sizes as $size)
              @php $v = $variants["{$stitch}|{$size}"] ?? null; $k = "variants.{$stitch}.{$size}"; $n = "variants[{$stitch}][{$size}]"; @endphp
              <div class="grid grid-cols-2 items-center gap-3 border p-3 sm:grid-cols-[90px_1fr_110px_110px] sm:border-0 sm:p-0">
                <label class="col-span-2 flex items-center gap-2 text-sm font-medium sm:col-span-1">
                  <input type="hidden" name="{{ $n }}[enabled]" value="0">
                  <input type="checkbox" name="{{ $n }}[enabled]" value="1" class="accent-ink" @checked($field("{$k}.enabled", $v?->is_active))>
                  {{ $stitch === 'stitched' ? $size : 'Unstitched' }}
                </label>
                <input name="{{ $n }}[sku]" @invalid("{$k}.sku") class="adm-input col-span-2 sm:col-span-1" placeholder="auto" value="{{ $field("{$k}.sku", $v?->sku) }}" aria-label="SKU {{ $size }}">
                <input name="{{ $n }}[stock]" @invalid("{$k}.stock") type="number" min="0" class="adm-input" placeholder="Stock" value="{{ $field("{$k}.stock", $v?->stock ?? 0) }}" aria-label="Stock {{ $size }}">
                <input name="{{ $n }}[price_delta]" @invalid("{$k}.price_delta") type="number" min="0" class="adm-input" placeholder="+0" value="{{ $field("{$k}.price_delta", $v?->price_delta ?? 0) }}" aria-label="Extra price {{ $size }}">
                @foreach (['sku', 'stock', 'price_delta'] as $f)
                  <x-admin.field-error :name="$k.'.'.$f" :prefix="$size.': '" class="col-span-2 sm:col-span-4" />
                @endforeach
              </div>
            @endforeach
          @endforeach
        </div>
      </section>

      @include('admin.products._colors')

      <section class="adm-card adm-card-pad">
        <div class="mb-4 flex items-baseline justify-between gap-3">
          <h2 class="adm-h2">Images</h2>
          <span class="text-[11px] text-mute italic">Recommended portrait 3:4</span>
        </div>

        @unless ($isNew)
          @if ($product->images->isNotEmpty())
            <p class="adm-muted mb-3">Drag to reorder — first is the main image, second shows on hover.</p>
            <div data-image-grid data-reorder-url="{{ route('admin.products.images.reorder', $product) }}" class="mb-6 grid grid-cols-3 gap-3 sm:grid-cols-4">
              @foreach ($product->images as $idx => $img)
                <div class="adm-thumb" data-image-id="{{ $img->id }}">
                  <img src="{{ $img->url }}" alt="{{ $img->alt }}" loading="lazy" decoding="async" class="h-full w-full object-cover" draggable="false">
                  <span data-image-tag class="absolute bottom-1.5 left-1.5 bg-ink px-1.5 py-0.5 text-[9px] tracking-widest text-white uppercase {{ $idx > 1 ? 'hidden' : '' }}">{{ $idx === 0 ? 'Primary' : ($idx === 1 ? 'Hover' : '') }}</span>
                  <button type="submit" form="img-del-{{ $img->id }}" class="absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center bg-ink text-sm text-white" aria-label="Delete image">×</button>
                </div>
              @endforeach
            </div>
          @endif
        @endunless

        @php
          $uploads = config('admin.uploads');
          $imageErrors = collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())
              ->when(request()->query('upload') === 'too-large', fn ($c) => $c->push(\App\Support\UploadLimits::submitTooLargeMessage()))
              ->unique()->values();
        @endphp
        <div class="adm-dropzone {{ $imageErrors->isNotEmpty() ? 'is-invalid' : '' }}" data-dropzone data-previews="#upload-previews" data-errors="#upload-errors" data-existing="{{ $existingCount }}"
             data-max="{{ $uploads['max_images'] }}" data-min-px="{{ $uploads['min_px'] }}" data-max-bytes="{{ \App\Support\UploadLimits::perFile() }}" data-max-total="{{ \App\Support\UploadLimits::perSubmit() }}">
          <p class="text-sm">Drag &amp; drop images here, or</p>
          <label class="adm-btn adm-btn-sm mt-1 cursor-pointer">Choose files
            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" aria-describedby="upload-help upload-errors">
          </label>
          <p id="upload-help" class="adm-muted mt-1 max-w-md leading-relaxed">JPG, PNG or WebP · max {{ $uploads['max_kb'] / 1024 }} MB each · up to {{ $uploads['max_images'] }} per product · Min {{ $uploads['min_px'] }}×{{ $uploads['min_px'] }} px, recommended 1200×1600 px (3:4) for sharp display on mobile, tablet &amp; laptop</p>
        </div>
        <div id="upload-errors" role="alert" class="break-words">
          @foreach ($imageErrors as $m)<p class="adm-error">{{ $m }}</p>@endforeach
        </div>
        <div id="upload-previews" class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4"></div>
      </section>
    </div>

    <aside class="space-y-6">
      <section class="adm-card adm-card-pad lg:sticky lg:top-24">
        <h2 class="adm-h2 mb-4">Categories</h2>
        <p class="adm-hint mb-3">Tick the most specific category only. Winter / Summer and Stitched / Unstitched pages fill in automatically.</p>
        @if ($errors->has('categories') || $errors->has('categories.*'))<p role="alert" class="adm-error mb-3">Please choose categories from the list below.</p>@endif
        <div class="max-h-96 overflow-y-auto pr-1">
          @foreach ($categories as [$c, $depth, $path, $selectable])
            @if ($selectable)
              <label class="flex min-w-0 items-start gap-2 py-1 text-sm" style="padding-left: {{ ($depth - 1) * 0.9 }}rem">
                <input type="checkbox" name="categories[]" value="{{ $c->id }}" class="mt-1 shrink-0 accent-ink" @checked(in_array($c->id, (array) old('categories', $selected)))>
                <span class="min-w-0">{{ $c->name }} @unless ($c->is_active)<span class="adm-muted">(hidden)</span>@endunless
                  <span class="adm-muted block break-words">{{ $path }}</span></span>
              </label>
            @else
              <p class="adm-micro mt-3 mb-1" style="padding-left: {{ ($depth - 1) * 0.9 }}rem">{{ $c->name }}</p>
            @endif
          @endforeach
        </div>

        <button type="submit" class="adm-btn-solid mt-6 w-full">{{ $isNew ? 'Create Product' : 'Save Changes' }}</button>
      </section>
    </aside>
  </form>

  {{-- Separate forms (HTML forbids nesting): image delete + product delete --}}
  @unless ($isNew)
    @foreach ($product->images as $img)
      <form id="img-del-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $img]) }}" data-confirm="Remove this image?">@csrf @method('DELETE')</form>
    @endforeach

    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-8" data-confirm="Delete this product? If it appears in past orders it will be hidden instead.">
      @csrf @method('DELETE')
      <button class="adm-btn-danger" type="submit">Delete / Deactivate Product</button>
    </form>
  @endunless
@endsection
