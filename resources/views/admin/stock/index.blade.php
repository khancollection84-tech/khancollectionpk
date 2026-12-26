@extends('layouts.admin')
@section('title', 'Stock')

@section('content')
  <h1 class="adm-h1 mb-6 sm:hidden">Stock</h1>

  <div class="adm-tabs mb-5">
    @foreach (['all' => 'All', 'low' => "Low (≤ {$threshold})", 'out' => 'Sold out'] as $key => $label)
      <a href="{{ route('admin.stock.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $q])) }}"
         class="adm-tab {{ $filter === $key ? 'is-active' : '' }}">{{ $label }}</a>
    @endforeach
  </div>

  <form method="GET" class="mb-6 flex gap-2 sm:max-w-md">
    @if ($filter !== 'all') <input type="hidden" name="filter" value="{{ $filter }}"> @endif
    <input type="search" name="q" value="{{ $q }}" placeholder="Search product or SKU…" class="adm-input" aria-label="Search stock">
    <button class="adm-btn shrink-0" type="submit">Search</button>
  </form>

  <div class="adm-card hidden overflow-x-auto md:block">
    <table class="adm-table">
      <thead><tr><th>Product</th><th>Variant</th><th>SKU</th><th>Level</th><th class="w-64">Set stock</th></tr></thead>
      <tbody>
        @forelse ($rows as $r)
          <tr>
            <td>{{ $r->title }} @unless ($r->is_visible)<span class="adm-chip adm-chip-muted ml-1">Hidden</span>@endunless</td>
            <td>@if ($r->hex)<span class="wrap-anywhere"><x-admin.color-dot :hex="$r->hex" class="mr-1.5 align-[-1px]" />{{ $r->label }}</span>@else{{ $r->label }}@endif @if ($r->is_off)<span class="adm-muted">(off)</span>@endif
              @if ($r->note)<span class="adm-muted mt-0.5 block">{{ $r->note }}</span>@endif</td>
            <td class="adm-muted">{{ $r->sku }}</td>
            <td><span class="adm-chip {{ ! $r->in_use || $r->stock > $threshold ? 'adm-chip-muted' : ($r->stock === 0 ? 'adm-chip-cancelled' : 'adm-chip-pending') }}">{{ $r->in_use && $r->stock === 0 ? 'Sold out' : $r->stock }}</span></td>
            <td>
              <form method="POST" action="{{ $r->url }}" class="flex gap-2" novalidate>
                @csrf @method('PATCH')
                <input type="number" name="stock" @invalid('stock', $r->bag) min="0" max="100000" value="{{ $errors->getBag($r->bag)->any() ? old('stock') : $r->stock }}" class="adm-input w-28 py-1.5" aria-label="{{ $r->field_label }}" required>
                <button class="adm-btn adm-btn-sm" type="submit">Save</button>
              </form>
              <x-admin.field-error name="stock" :bag="$r->bag" />
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="py-12 text-center text-mute">Nothing here.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="space-y-3 md:hidden">
    @forelse ($rows as $r)
      <div class="adm-card p-4">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="truncate font-medium">{{ $r->title }}</p>
            <p class="adm-muted break-words">@if ($r->hex)<x-admin.color-dot :hex="$r->hex" class="mr-1 align-[-1px]" />@endif{{ $r->label }} · {{ $r->sku }}</p>
            @if ($r->note)<p class="adm-muted mt-0.5 break-words">{{ $r->note }}</p>@endif
          </div>
          <span class="adm-chip {{ ! $r->in_use || $r->stock > $threshold ? 'adm-chip-muted' : ($r->stock === 0 ? 'adm-chip-cancelled' : 'adm-chip-pending') }}">{{ $r->in_use && $r->stock === 0 ? 'Sold out' : $r->stock }}</span>
        </div>
        <form method="POST" action="{{ $r->url }}" class="mt-3 flex gap-2" novalidate>
          @csrf @method('PATCH')
          <input type="number" name="stock" @invalid('stock', $r->bag) min="0" max="100000" value="{{ $errors->getBag($r->bag)->any() ? old('stock') : $r->stock }}" class="adm-input py-2" aria-label="{{ $r->field_label }}" required>
          <button class="adm-btn-solid shrink-0" type="submit">Save</button>
        </form>
        <x-admin.field-error name="stock" :bag="$r->bag" />
      </div>
    @empty
      <p class="adm-card px-4 py-10 text-center text-sm text-mute">Nothing here.</p>
    @endforelse
  </div>

  {{ $rows->links('partials.admin.pagination') }}
@endsection
