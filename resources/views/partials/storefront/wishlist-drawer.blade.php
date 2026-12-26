{{-- Right wishlist drawer. Body is rendered by the server (partials.storefront.wishlist-body) and refreshed via fetch(). --}}
<div id="wishlist-drawer" class="drawer fixed inset-0 z-50" data-drawer data-wishlist-url="{{ route('store.wishlist.show') }}" role="dialog" aria-modal="true" aria-label="My wishlist" aria-hidden="true">
  <div data-overlay-close class="drawer__backdrop absolute inset-0 bg-black/50 backdrop-blur-xs"></div>

  <aside class="drawer__panel drawer__panel--right absolute right-0 top-0 bottom-0 w-full max-w-md bg-white flex flex-col shadow-2xl">
    <div class="px-6 py-5 border-b border-gray-200 flex items-center justify-between shrink-0">
      <h2 class="font-serif text-xl tracking-[0.18em] uppercase">My Wishlist</h2>
      <button type="button" data-overlay-close aria-label="Close wishlist" class="p-1 hover:opacity-60">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>
    </div>

    <div id="wishlist-body" class="flex-1 flex flex-col min-h-0" aria-live="polite">
      <div class="flex-1 flex items-center justify-center text-[10px] tracking-[0.25em] uppercase text-brand-muted">Loading your wishlist…</div>
    </div>
  </aside>
</div>
