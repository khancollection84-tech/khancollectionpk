{{-- Left slide-out menu drawer: Women / Men / Seasons & Styles --}}
<div id="menu-drawer" class="drawer fixed inset-0 z-50" data-drawer role="dialog" aria-modal="true" aria-label="Site menu" aria-hidden="true">
  <div data-overlay-close class="drawer__backdrop absolute inset-0 bg-black/45"></div>

  <aside class="drawer__panel drawer__panel--left relative w-[320px] sm:w-[390px] max-w-[86vw] bg-white h-full flex flex-col justify-between shadow-2xl overflow-y-auto">
    <div>
      <div class="pt-6 px-7 sm:px-8 pb-3 flex items-center justify-between border-b border-gray-100">
        <span class="text-[10px] tracking-[0.28em] uppercase text-brand-muted">Menu</span>
        <button type="button" data-overlay-close aria-label="Close menu" class="p-1 -mr-1 text-brand-black hover:opacity-60 transition">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>

      <nav aria-label="Collections" class="px-7 sm:px-8 mt-5 space-y-6">
        @foreach ($nav['menu'] as $branch)
          @if ($branch['category'])
            <ul>@include('partials.storefront._menu-node', ['node' => $branch, 'depth' => 1])</ul>
          @else
            <div>
              <p class="text-[11px] tracking-[0.26em] uppercase font-semibold text-brand-black pb-2 border-b border-gray-200">{{ $branch['heading'] }}</p>
              <ul class="mt-2 divide-y divide-gray-100 text-[12px] tracking-[0.2em] uppercase text-brand-black font-normal">
                @foreach ($branch['children'] as $item)
                  <li><a href="{{ route('store.collection', $item['category']->slug) }}" data-drawer-link class="block w-full text-left py-3 hover:pl-1.5 transition-all">{{ $item['category']->name }}</a></li>
                @endforeach
              </ul>
            </div>
          @endif
        @endforeach
      </nav>
    </div>

    <div class="mt-8 bg-white">
      <div class="border-t border-gray-200 px-7 sm:px-8 py-4 flex items-center justify-between text-brand-black">
@include('partials.storefront._social-row')
      </div>

      <div class="border-t border-gray-200 px-7 sm:px-8 py-4">
        <a href="{{ $isAdmin ? route('admin.dashboard') : route('store.account') }}" class="flex items-center gap-3 text-[11px] tracking-[0.24em] uppercase text-brand-black font-normal hover:opacity-70 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>
          <span>{{ $isAdmin ? 'Admin Panel' : 'Account' }}</span>
        </a>
      </div>

      <div class="border-t border-gray-200 px-7 sm:px-8 py-4">
        <p class="text-[11px] tracking-[0.24em] uppercase text-brand-black font-normal">Pakistan &middot; PKR &middot; Cash On Delivery</p>
      </div>
    </div>
  </aside>
</div>
