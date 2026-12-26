@extends('layouts.admin')
@section('title', 'Products')

@section('content')
  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="adm-h1 sm:hidden">Products</h1>
    <form method="GET" class="flex flex-1 gap-2 sm:max-w-md">
      <input type="search" name="q" value="{{ $q }}" placeholder="Search title or SKU…" class="adm-input" aria-label="Search products">
      <button class="adm-btn shrink-0" type="submit">Search</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="adm-btn-solid">+ New Product</a>
  </div>

  <div class="adm-card hidden overflow-x-auto md:block">
    <table class="adm-table">
      <thead><tr><th class="w-20">Image</th><th>Product</th><th>SKU</th><th class="text-right">Price</th><th class="text-right">Stock</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @forelse ($products as $p)
          <tr>
            <td>@if ($p->images->first())<img src="{{ $p->images->first()->url }}" alt="" loading="lazy" decoding="async" class="h-16 w-12 border object-cover">@else<span class="adm-muted">—</span>@endif</td>
            <td><a href="{{ route('admin.products.edit', $p) }}" class="text-[14px] leading-snug font-medium hover:underline">{{ $p->title }}</a>
              <span class="adm-muted block">{{ $p->variants_count }} {{ Str::plural('variant', $p->variants_count) }}</span></td>
            <td class="adm-muted">{{ $p->sku }}</td>
            <td class="text-right">PKR {{ number_format($p->price) }}</td>
            <td class="text-right">{{ (int) $p->stock_total }}@if ($p->stock_hint)<span class="adm-muted ml-auto block w-min">{{ $p->stock_hint }}</span>@endif</td>
            <td><span class="adm-chip {{ $p->is_active ? 'adm-chip-confirmed' : 'adm-chip-muted' }}">{{ $p->is_active ? 'Active' : 'Hidden' }}</span></td>
            <td class="text-right whitespace-nowrap">
              <a href="{{ route('store.product', $p->slug) }}" target="_blank" rel="noopener" class="adm-link mr-3" aria-label="View {{ $p->title }} on the storefront">View ↗</a>
              <a href="{{ route('admin.products.edit', $p) }}" class="adm-btn adm-btn-sm">Edit</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="py-12 text-center text-mute">No products found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="space-y-3 md:hidden">
    @forelse ($products as $p)
      <div class="adm-card">
        <a href="{{ route('admin.products.edit', $p) }}" class="flex gap-4 p-4">
          @if ($p->images->first())<img src="{{ $p->images->first()->url }}" alt="" loading="lazy" decoding="async" class="h-24 w-[72px] shrink-0 border object-cover">@endif
          <div class="min-w-0 flex-1">
            <p class="text-[15px] leading-snug font-medium break-words">{{ $p->title }}</p>
            <p class="adm-muted mt-1">{{ $p->sku }} · {{ (int) $p->stock_total }} in stock{{ $p->stock_hint ? " ({$p->stock_hint})" : '' }}</p>
            <div class="mt-2 flex items-center justify-between">
              <span class="text-sm">PKR {{ number_format($p->price) }}</span>
              <span class="adm-chip {{ $p->is_active ? 'adm-chip-confirmed' : 'adm-chip-muted' }}">{{ $p->is_active ? 'Active' : 'Hidden' }}</span>
            </div>
          </div>
        </a>
        <a href="{{ route('store.product', $p->slug) }}" target="_blank" rel="noopener" class="adm-link block border-t px-4 py-3" aria-label="View {{ $p->title }} on the storefront">View ↗</a>
      </div>
    @empty
      <p class="adm-card px-4 py-10 text-center text-sm text-mute">No products found.</p>
    @endforelse
  </div>

  {{ $products->links('partials.admin.pagination') }}
@endsection
