{{-- One node of the menu tree. $node = ['category' => Category, 'children' => [...]], $depth starts at 1 (Women / Men). --}}
@php
  $c = $node['category'];
  $kids = $node['children'];
  $uid = 'menu-branch-'.$c->id;
  $open = $depth === 1;   // the two big branches start open, everything deeper starts folded
  $row = match ($depth) {
      1 => 'text-[11px] tracking-[0.26em] font-semibold text-brand-black',
      2 => 'text-[12px] tracking-[0.2em] text-brand-black',
      default => 'text-[11.5px] tracking-[0.18em] text-brand-muted',
  };
@endphp
<li class="min-w-0">
  <div class="flex items-center justify-between gap-2 {{ $depth === 1 ? 'border-b border-gray-200' : '' }}">
    <a href="{{ route('store.collection', $c->slug) }}" data-drawer-link
       class="block min-w-0 flex-1 py-2.5 uppercase hover:text-brand-gold transition {{ $row }}">{{ $c->name }}</a>
    @if ($kids)
      <button type="button" data-tree-toggle aria-controls="{{ $uid }}" aria-expanded="{{ $open ? 'true' : 'false' }}"
              aria-label="Show or hide {{ $c->name }}" class="tree-toggle shrink-0 p-2 -mr-2 text-brand-muted hover:text-brand-black transition">
        <svg class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
      </button>
    @endif
  </div>
  @if ($kids)
    <ul id="{{ $uid }}" @unless ($open) hidden @endunless class="min-w-0 {{ $depth === 1 ? 'mt-1' : '' }} ml-3 pl-3 border-l border-gray-200">
      @foreach ($kids as $child)
        @include('partials.storefront._menu-node', ['node' => $child, 'depth' => $depth + 1])
      @endforeach
    </ul>
  @endif
</li>
