@extends('layouts.admin')
@php $isNew = ! $category->exists; @endphp
@section('title', $isNew ? 'New Category' : 'Edit Category')

@section('content')
  <a href="{{ route('admin.categories.index') }}" class="adm-link">← Categories</a>
  <h1 class="adm-h1 mt-3 mb-6 sm:hidden">{{ $isNew ? 'New Category' : 'Edit Category' }}</h1>

  @php $locked = ! $isNew && $category->isStructural(); @endphp

  <form method="POST" action="{{ $isNew ? route('admin.categories.store') : route('admin.categories.update', $category) }}"
        class="mt-6 max-w-3xl space-y-6" novalidate data-slug-form @if ($isNew) data-slug-auto @endif>
    @csrf
    @unless ($isNew) @method('PUT') @endunless

    <section class="adm-card adm-card-pad space-y-5">
      <div class="grid gap-5 sm:grid-cols-2">
        <div>
          <label class="adm-label" for="name">Name</label>
          <input id="name" name="name" @invalid('name') class="adm-input" value="{{ old('name', $category->name) }}" required maxlength="80" data-slug-source>
          <p class="adm-hint">Shown in the menu, header tabs and footer.</p>
          <x-admin.field-error name="name" />
        </div>
        <div>
          <label class="adm-label" for="slug">URL slug</label>
          <div class="flex gap-2">
            <input id="slug" name="slug" @invalid('slug') class="adm-input" value="{{ old('slug', $category->slug) }}" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" data-slug-target
                   @if ($locked) readonly @else @unless ($isNew) required @endunless @endif>
            @unless ($locked)
              <button type="button" class="adm-btn shrink-0" data-slug-sync>Sync from name</button>
            @endunless
          </div>
          <p class="adm-hint">/collections/<span class="text-body" data-slug-preview>{{ old('slug', $category->slug) ?: 'your-slug' }}</span></p>
          @if ($locked)
            <p class="adm-hint">Locked — used by storefront filters and header tabs. Name, title, order and visibility remain editable.</p>
          @elseif (! $isNew)
            <p class="adm-hint">Changing it keeps the old address working: it will 301-redirect here.</p>
          @else
            <p class="adm-hint">Generated from the name; edit if you like. Lowercase letters, numbers and hyphens.</p>
          @endif
          <x-admin.field-error name="slug" />
        </div>
      </div>

      <div>
        <label class="adm-label" for="title">Page title</label>
        <input id="title" name="title" @invalid('title') class="adm-input" value="{{ old('title', $category->title) }}" required maxlength="120">
        <x-admin.field-error name="title" />
      </div>
      <div>
        <label class="adm-label" for="subtitle">Subtitle</label>
        <input id="subtitle" name="subtitle" @invalid('subtitle') class="adm-input" value="{{ old('subtitle', $category->subtitle) }}" maxlength="255">
        <x-admin.field-error name="subtitle" />
      </div>

      <div class="grid gap-5 sm:grid-cols-3">
        <div>
          <label class="adm-label" for="type">Type</label>
          @if ($isNew)
            <select id="type" name="type" @invalid('type') class="adm-input" required>
              @foreach (['collection' => 'Collection', 'group' => 'Group', 'season' => 'Season', 'style' => 'Style'] as $v => $l)
                <option value="{{ $v }}" @selected(old('type', $category->type) === $v)>{{ $l }}</option>
              @endforeach
            </select>
          @else
            <input class="adm-input" value="{{ ucfirst($category->type) }}" readonly aria-label="Type">
          @endif
          <x-admin.field-error name="type" />
        </div>
        <div>
          <label class="adm-label" for="parent_id">Inside</label>
          @if ($locked || (! $isNew && $category->type === 'group'))
            <input class="adm-input" value="Top level" readonly aria-label="Parent category">
          @else
            @php $currentParent = (string) old('parent_id', $category->parent_id); @endphp
            <select id="parent_id" name="parent_id" @invalid('parent_id') class="adm-input">
              <option value="">Top level</option>
              @foreach ($parents as [$p, $depth, $path, $allowed])
                <option value="{{ $p->id }}" @disabled(! $allowed && (string) $p->id !== $currentParent) @selected($currentParent === (string) $p->id)>{{ str_repeat('— ', $depth - 1) }}{{ $p->name }}@if ($depth > 1) ({{ $path }})@endif @unless ($allowed) · too deep @endunless</option>
              @endforeach
            </select>
            <p class="adm-hint">Up to 4 levels, e.g. Women › Winter › Unstitched › Khaddar.</p>
          @endif
          <x-admin.field-error name="parent_id" />
        </div>
        <div>
          <label class="adm-label" for="sort_order">Order</label>
          <input id="sort_order" name="sort_order" @invalid('sort_order') type="number" min="0" max="65535" class="adm-input" value="{{ old('sort_order', $isNew ? $nextOrder : $category->sort_order) }}" required>
          <x-admin.field-error name="sort_order" />
        </div>
      </div>

      <label class="flex items-center gap-2 text-[13px]">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
        Active — shown in the storefront menu
      </label>
    </section>

    @unless ($isNew)
      <section class="adm-card adm-card-pad">
        <h2 class="adm-h2 mb-3">Details</h2>
        <p class="text-[13px]">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }} attached @if ($category->children_count) · {{ $category->children_count }} {{ Str::plural('category', $category->children_count) }} inside @endif</p>
        @if ($category->redirects->isNotEmpty())
          <p class="adm-micro mt-4 mb-2">Old addresses redirecting here (301)</p>
          <ul class="space-y-1 text-[13px] text-mute">
            @foreach ($category->redirects as $r)<li>/collections/{{ $r->old_slug }}</li>@endforeach
          </ul>
        @endif
      </section>
    @endunless

    <div class="flex flex-wrap items-center gap-3">
      <button type="submit" class="adm-btn-solid">{{ $isNew ? 'Create Category' : 'Save Changes' }}</button>
      <a href="{{ route('admin.categories.index') }}" class="adm-btn-ghost">Cancel</a>
      @if (! $isNew && ! $category->isStructural() && $category->children_count === 0)
        <button type="button" class="adm-btn-danger ml-auto" data-modal-open="delete-category" data-action="{{ route('admin.categories.destroy', $category) }}" data-name="{{ $category->name }}" data-count="{{ $category->products_count }}">Delete</button>
      @endif
    </div>
  </form>

  @unless ($isNew)
    @include('admin.categories._delete-modal')
  @endunless
@endsection
