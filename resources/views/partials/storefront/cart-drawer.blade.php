{{-- Right shopping bag drawer (COD). Body is rendered by the server (partials.storefront.cart-body) and refreshed via fetch(). --}}
<div id="cart-drawer" class="drawer fixed inset-0 z-50" data-drawer data-cart-url="{{ route('store.cart.show') }}" role="dialog" aria-modal="true" aria-label="Shopping bag" aria-hidden="true">
  <div data-overlay-close class="drawer__backdrop absolute inset-0 bg-black/45"></div>

  <aside class="drawer__panel drawer__panel--right ml-auto relative w-[340px] sm:w-[410px] max-w-[90vw] bg-white h-full flex flex-col shadow-2xl">
    <div class="px-6 py-5 border-b border-gray-200 flex items-center justify-between shrink-0">
      <div>
        <h2 class="text-xs tracking-[0.25em] uppercase font-semibold">Shopping Bag</h2>
        <p class="text-[10px] text-brand-muted tracking-wider mt-0.5">Cash On Delivery Eligible</p>
      </div>
      <button type="button" data-overlay-close aria-label="Close shopping bag" class="p-1 hover:opacity-60 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>
    </div>

    <div id="cart-body" class="flex-1 flex flex-col min-h-0" aria-live="polite">
      <div class="flex-1 flex items-center justify-center text-[10px] tracking-[0.25em] uppercase text-brand-muted">Loading your bag…</div>
    </div>
  </aside>
</div>
