@extends('layouts.app', ['title' => $title, 'activeTab' => $activeTab])

@php
  $sorts = config('storefront.sorts');
  $currentSort = $filters['sort'] ?? 'featured';
  $radio = 'accent-brand-black w-3.5 h-3.5';
  $groupHeading = 'text-[10px] tracking-[0.24em] uppercase text-brand-muted font-semibold mb-3';
@endphp

@section('content')
  {{-- Collection heading + sub-category pills --}}
  <section class="bg-brand-beige/35 border-b border-gray-200 pt-8 pb-6 sm:pt-12 sm:pb-8 px-4 sm:px-8">
    <div class="max-w-[1440px] mx-auto text-center reveal-up">
      <nav aria-label="Breadcrumb" class="text-[10px] tracking-[0.26em] uppercase text-brand-muted mb-2">
        <a href="{{ route('store.home') }}" class="hover:text-brand-black transition">Home</a>
        @forelse ($trail as $step)
          <span class="mx-2">/</span>
          @if ($loop->last)
            <span class="text-brand-black">{{ $step->name }}</span>
          @else
            <a href="{{ route('store.collection', $step->slug) }}" class="hover:text-brand-black transition">{{ $step->name }}</a>
          @endif
        @empty
          <span class="mx-2">/</span>
          <span class="text-brand-black">{{ $title }}</span>
        @endforelse
      </nav>

      <h1 class="font-serif text-3xl sm:text-5xl tracking-[0.1em] uppercase font-normal text-brand-black">{{ $title }}</h1>
      <p class="text-xs sm:text-sm text-brand-muted font-light max-w-xl mx-auto mt-2">{{ $subtitle }}</p>

      <div class="mt-6 sm:mt-8 flex items-center justify-start sm:justify-center gap-2 overflow-x-auto no-scrollbar pb-1">
        @php $pillBase = 'shrink-0 px-4 py-2 text-[10px] sm:text-[11px] tracking-[0.2em] uppercase border transition'; @endphp
        <a href="{{ route('store.collection') }}" @if (! $category) aria-current="page" @endif
           @class([$pillBase, 'bg-brand-black text-white border-brand-black' => ! $category, 'bg-white text-brand-muted border-gray-200 hover:border-brand-black hover:text-brand-black' => $category])>All</a>
        @foreach ($pills as $pill)
          @php $isActive = $category && $category->slug === $pill->slug; @endphp
          <a href="{{ route('store.collection', $pill->slug) }}" @if ($isActive) aria-current="page" @endif
             @class([$pillBase, 'bg-brand-black text-white border-brand-black' => $isActive, 'bg-white text-brand-muted border-gray-200 hover:border-brand-black hover:text-brand-black' => ! $isActive])>{{ $pill->name }}</a>
        @endforeach
      </div>
    </div>
  </section>

  {{-- Sticky filter / density / sort bar --}}
  <div class="sticky top-24 sm:top-[120px] z-30 bg-white/95 backdrop-blur-md border-b border-gray-200">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-12 sm:h-14 flex items-center justify-between gap-2 text-[11px] tracking-[0.2em] uppercase">

      <div class="flex items-center gap-4 sm:gap-6">
        <button type="button" data-drawer-open="filter-drawer" aria-controls="filter-drawer" class="flex items-center gap-2 py-1.5 hover:opacity-65 transition font-medium">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" /></svg>
          <span>Filter</span>
          @if (count($chips) > 0)
            <span class="bg-brand-black text-white text-[9px] px-1.5 py-0.5 leading-none">{{ count($chips) }}</span>
          @endif
        </button>

        <span class="hidden sm:inline text-gray-300" aria-hidden="true">|</span>
        <span class="hidden sm:inline text-brand-muted text-[10px] tracking-[0.22em]">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('Product', $products->total()) }}</span>
      </div>

      <div class="hidden md:flex items-center gap-3 text-brand-muted" role="group" aria-label="Grid columns">
        <span class="text-[9px] tracking-[0.25em] mr-1">View</span>
        @foreach ([2, 3, 4] as $cols)
          <button type="button" data-grid-cols="{{ $cols }}" aria-label="{{ $cols }} columns" title="{{ $cols }} columns" class="p-1 transition {{ $cols === 4 ? 'text-brand-black' : 'hover:text-brand-black' }}">
            <span class="inline-flex gap-0.5">@for ($i = 0; $i < $cols; $i++)<i class="w-1.5 h-3.5 bg-current block"></i>@endfor</span>
          </button>
        @endforeach
      </div>

      <div class="flex items-center gap-2">
        <label for="sort-select" class="hidden sm:inline text-[10px] text-brand-muted tracking-[0.22em]">Sort:</label>
        <select id="sort-select" name="sort" form="collection-filters" data-auto-submit
                class="bg-transparent text-[10px] sm:text-[11px] tracking-[0.18em] uppercase font-medium text-brand-black outline-hidden cursor-pointer pr-1">
          @foreach ($sorts as $value => $label)
            <option value="{{ $value }}" @selected($currentSort === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>

  {{-- Product grid / empty state --}}
  <div class="max-w-[1440px] mx-auto px-3.5 sm:px-8 py-8 sm:py-14 min-h-[60vh]">
    @if (count($chips) > 0)
      <div class="flex flex-wrap items-center gap-2 mb-6">
        @foreach ($chips as $chip)
          <a href="{{ $chip['url'] }}" class="inline-flex items-center gap-2 bg-brand-beige px-3 py-1.5 text-[10px] tracking-[0.18em] uppercase text-brand-black border border-gray-200 hover:border-brand-black transition" aria-label="Remove filter {{ $chip['label'] }}">
            <span>{{ $chip['label'] }}</span><span aria-hidden="true" class="text-xs leading-none">&times;</span>
          </a>
        @endforeach
        <a href="{{ $clearUrl }}" class="text-[10px] tracking-[0.2em] uppercase underline text-brand-muted hover:text-brand-black ml-1">Clear All</a>
      </div>
    @endif

    @if ($products->isEmpty())
      <x-storefront.empty-state
        :message="count($chips) > 0 ? 'No products matched your selected filters. Reset filters or view all available suits.' : 'New arrivals for this collection will be updated soon. Explore our available Women\'s Khaddar 3-Piece and Men\'s Wash & Wear suits.'"
        :reset-href="count($chips) > 0 ? $clearUrl : null"
        cta-label="View All Products" :cta-href="route('store.collection')" />
    @else
      <div id="product-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-3.5 gap-y-9 sm:gap-x-6 sm:gap-y-12 transition-all duration-300">
        @foreach ($products as $product)
          <x-storefront.product-card :product="$product" :index="$loop->index" :eager="$loop->index < 4" />
        @endforeach
      </div>

      @if ($products->hasPages())
        <nav class="mt-14 flex items-center justify-center gap-4 text-[10px] tracking-[0.22em] uppercase" aria-label="Pagination">
          @if ($products->previousPageUrl())
            <a href="{{ $products->previousPageUrl() }}" rel="prev" class="border border-brand-black px-6 py-3 hover:bg-brand-black hover:text-white transition">Previous</a>
          @endif
          <span class="text-brand-muted">Page {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
          @if ($products->nextPageUrl())
            <a href="{{ $products->nextPageUrl() }}" rel="next" class="border border-brand-black px-6 py-3 hover:bg-brand-black hover:text-white transition">Next</a>
          @endif
        </nav>
      @endif
    @endif
  </div>

  {{-- Filter drawer (left). A plain GET form: results are server-filtered and bookmarkable. --}}
  <div id="filter-drawer" class="drawer fixed inset-0 z-50" data-drawer role="dialog" aria-modal="true" aria-label="Filter products" aria-hidden="true">
    <div data-overlay-close class="drawer__backdrop absolute inset-0 bg-black/45"></div>

    <aside class="drawer__panel drawer__panel--left relative w-[320px] sm:w-[380px] max-w-[88vw] bg-white h-full overflow-y-auto shadow-2xl">
      <form id="collection-filters" method="GET" action="{{ url()->current() }}" data-filter-form class="min-h-full flex flex-col justify-between">
        <div class="p-6 sm:p-8 space-y-7">
          <div class="flex items-center justify-between border-b border-gray-200 pb-4">
            <h2 class="text-xs tracking-[0.26em] uppercase font-semibold">Filter Products</h2>
            <button type="button" data-overlay-close aria-label="Close filters" class="p-1 text-brand-black hover:opacity-60 transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>

          @foreach ([
            ['gender', 'Department', 'All (Women & Men)', config('storefront.genders')],
            ['season', 'Season', 'All Seasons', config('storefront.seasons')],
            ['stitch', 'Stitch Preference', 'All', config('storefront.stitch_types')],
          ] as [$name, $heading, $allLabel, $options])
            <fieldset @class(['border-t border-gray-200 pt-6' => $name !== 'gender'])>
              <legend class="{{ $groupHeading }}">{{ $heading }}</legend>
              <div class="space-y-2.5 text-xs">
                <label class="flex items-center gap-3 cursor-pointer">
                  <input type="radio" name="{{ $name }}" value="" class="{{ $radio }}" @checked(! isset($filters[$name]))>
                  <span>{{ $allLabel }}</span>
                </label>
                @foreach ($options as $value => $label)
                  <label class="flex items-center gap-3 cursor-pointer">
                    <input type="radio" name="{{ $name }}" value="{{ $value }}" class="{{ $radio }}" @checked(($filters[$name] ?? null) === $value)>
                    <span>{{ $label }}</span>
                  </label>
                @endforeach
              </div>
            </fieldset>
          @endforeach

          <fieldset class="border-t border-gray-200 pt-6">
            <legend class="{{ $groupHeading }}">Fabric</legend>
            <div class="flex flex-wrap gap-2">
              @php $fabricPill = 'px-3 py-1.5 text-[10px] tracking-[0.18em] uppercase border border-gray-300 text-brand-black hover:border-brand-black transition cursor-pointer has-checked:bg-brand-black has-checked:text-white has-checked:border-brand-black has-focus-visible:ring-2 has-focus-visible:ring-brand-gold'; @endphp
              <label class="{{ $fabricPill }}">
                <input type="radio" name="fabric" value="" class="sr-only" @checked(! isset($filters['fabric']))>All
              </label>
              @foreach (config('storefront.fabrics') as $fabric)
                <label class="{{ $fabricPill }}">
                  <input type="radio" name="fabric" value="{{ $fabric }}" class="sr-only" @checked(($filters['fabric'] ?? null) === $fabric)>{{ $fabric }}
                </label>
              @endforeach
            </div>
          </fieldset>

          <fieldset class="border-t border-gray-200 pt-6">
            <legend class="{{ $groupHeading }}">Price Range (PKR)</legend>
            <div class="space-y-2.5 text-xs">
              <label class="flex items-center gap-3 cursor-pointer">
                <input type="radio" name="price" value="" class="{{ $radio }}" @checked(! isset($filters['price']))>
                <span>All Prices</span>
              </label>
              @foreach (config('storefront.price_ranges') as $value => $range)
                <label class="flex items-center gap-3 cursor-pointer">
                  <input type="radio" name="price" value="{{ $value }}" class="{{ $radio }}" @checked(($filters['price'] ?? null) === $value)>
                  <span>{{ $range['label'] }}</span>
                </label>
              @endforeach
            </div>
          </fieldset>
        </div>

        <div class="p-6 border-t border-gray-200 grid grid-cols-2 gap-3 bg-brand-beige/40">
          <a href="{{ $clearUrl }}" class="text-center border border-brand-black py-3 text-[10px] tracking-[0.22em] uppercase hover:bg-gray-100 transition">Clear All</a>
          <button type="submit" class="bg-brand-black text-white py-3 text-[10px] tracking-[0.22em] uppercase hover:bg-brand-charcoal transition">View Results</button>
        </div>
      </form>
    </aside>
  </div>
@endsection
