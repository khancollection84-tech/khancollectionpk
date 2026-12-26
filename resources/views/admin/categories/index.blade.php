@extends('layouts.admin')
@section('title', 'Categories')

@section('content')
  <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="adm-h1 sm:hidden">Categories</h1>
      <p class="adm-muted max-w-2xl">The tree below is the storefront menu: Women and Men, then Winter and Summer, then Stitched or Unstitched, then fabrics. A hidden category shows “No products to show”; a deleted one returns 404. Renaming a URL keeps the old address working with a redirect.</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="adm-btn-solid">New Category</a>
  </div>

  {{-- md+: indented tree table --}}
  <div class="adm-card hidden overflow-x-auto md:block">
    <table class="adm-table">
      <thead><tr><th>Category</th><th>URL</th><th class="text-right">Products</th><th class="text-right">Order</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
      <tbody>
        @foreach ($rows as [$c, $depth])
          <tr>
            <td class="font-medium" style="padding-left: {{ 0.75 + ($depth - 1) * 1.5 }}rem">
              @if ($depth > 1)<span class="text-faint" aria-hidden="true">└ </span>@endif{{ $c->name }}
              <span class="adm-muted font-normal">· {{ $c->type }}</span>
            </td>
            <td class="text-mute">/{{ $c->slug }}</td>
            <td class="text-right" title="{{ $c->products_count }} directly, {{ $counts[$c->id] }} including everything inside">{{ $counts[$c->id] }}@if ($counts[$c->id] !== $c->products_count)<span class="adm-muted"> ({{ $c->products_count }} direct)</span>@endif</td>
            <td class="text-right">{{ $c->sort_order }}</td>
            <td><span class="adm-chip {{ $c->is_active ? 'adm-chip-confirmed' : 'adm-chip-muted' }}">{{ $c->is_active ? 'Active' : 'Hidden' }}</span></td>
            <td class="text-right whitespace-nowrap">
              <a href="{{ route('admin.categories.edit', $c) }}" class="adm-link">Edit</a>
              @if ($c->isStructural())
                <span class="adm-muted ml-3" title="Used by storefront filters">Locked</span>
              @elseif ($c->children_count > 0)
                <span class="adm-muted ml-3" title="Move or delete its categories first">Has {{ $c->children_count }} inside</span>
              @else
                <button type="button" class="adm-link ml-3" data-modal-open="delete-category" data-action="{{ route('admin.categories.destroy', $c) }}" data-name="{{ $c->name }}" data-count="{{ $c->products_count }}">Delete</button>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{-- below md: stacked, indented cards --}}
  <div class="space-y-3 md:hidden">
    @foreach ($rows as [$c, $depth])
      <div class="adm-card min-w-0 p-4" style="margin-left: {{ min($depth - 1, 3) * 0.75 }}rem">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-medium break-words">{{ $c->name }} <span class="adm-muted font-normal">· {{ $c->type }}</span></p>
            <p class="adm-muted break-all">/{{ $c->slug }}</p>
          </div>
          <span class="adm-chip shrink-0 {{ $c->is_active ? 'adm-chip-confirmed' : 'adm-chip-muted' }}">{{ $c->is_active ? 'Active' : 'Hidden' }}</span>
        </div>
        <p class="adm-muted mt-2">{{ $counts[$c->id] }} {{ Str::plural('product', $counts[$c->id]) }} · order {{ $c->sort_order }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-4 border-t pt-3">
          <a href="{{ route('admin.categories.edit', $c) }}" class="adm-link">Edit</a>
          @if ($c->isStructural())
            <span class="adm-muted">Locked</span>
          @elseif ($c->children_count > 0)
            <span class="adm-muted">Has {{ $c->children_count }} inside</span>
          @else
            <button type="button" class="adm-link" data-modal-open="delete-category" data-action="{{ route('admin.categories.destroy', $c) }}" data-name="{{ $c->name }}" data-count="{{ $c->products_count }}">Delete</button>
          @endif
        </div>
      </div>
    @endforeach
  </div>

  @include('admin.categories._delete-modal')
@endsection
