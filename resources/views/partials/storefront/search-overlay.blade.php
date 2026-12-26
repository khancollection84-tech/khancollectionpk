{{-- Search overlay. Results are fetched from store.search and rendered with textContent only (see search.js). --}}
<div id="search-overlay" data-search-url="{{ route('store.search') }}" class="search-overlay fixed inset-0 bg-black/50 backdrop-blur-xs z-50" role="dialog" aria-modal="true" aria-label="Search products" aria-hidden="true">
  <div data-overlay-close class="absolute inset-0" aria-hidden="true"></div>

  <div class="relative bg-white w-full py-6 sm:py-8 px-4 sm:px-10 shadow-xl">
    <div class="max-w-4xl mx-auto">
      <div class="flex items-center gap-3 border-b border-brand-black pb-3">
        <svg class="w-5 h-5 text-brand-muted shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
        <input type="search" id="search-input" maxlength="60" enterkeyhint="search" aria-label="Search products" autocomplete="off"
               placeholder="Search khaddar, wash &amp; wear..."
               class="w-full text-sm sm:text-lg font-light outline-hidden placeholder:text-brand-muted bg-transparent">
        <button type="button" data-overlay-close aria-label="Close search" class="p-2 text-brand-black hover:opacity-60">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>
      <p id="search-status" class="mt-6 text-xs tracking-[0.18em] uppercase text-brand-muted min-h-[1rem]" role="status" aria-live="polite"></p>
      <div id="search-results" class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-4 max-h-[60vh] overflow-y-auto"></div>
    </div>
  </div>
</div>
