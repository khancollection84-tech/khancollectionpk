<footer class="bg-brand-beige/60 pt-12 sm:pt-14 pb-0 px-4 sm:px-8 text-brand-black overflow-hidden border-t border-gray-200">
  <div class="max-w-[1440px] mx-auto">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 pb-12 text-xs reveal-up">
      <div>
        <h4 class="tracking-[0.22em] uppercase font-semibold mb-4">Customer Care</h4>
        <ul class="space-y-2.5 text-brand-muted">
          <li><a href="{{ route('store.contact') }}" class="hover:text-brand-black transition">Contact Us</a></li>
          <li><a href="{{ route('store.track') }}" class="hover:text-brand-black transition">Track Your Order</a></li>
          <li><a href="{{ route('store.contact') }}#policies" class="hover:text-brand-black transition">Returns &amp; Exchange</a></li>
        </ul>
      </div>
      <div>
        <h4 class="tracking-[0.22em] uppercase font-semibold mb-4">Information</h4>
        <ul class="space-y-2.5 text-brand-muted">
          <li><a href="{{ route('store.contact') }}#policies" class="hover:text-brand-black transition">Privacy Policy</a></li>
        </ul>
      </div>
      <div>
        <h4 class="tracking-[0.22em] uppercase font-semibold mb-4">Collections</h4>
        <ul class="space-y-2.5 text-brand-muted">
          @foreach ($nav['footer'] as $link)
            <li><a href="{{ route('store.collection', $link->slug) }}" class="hover:text-brand-black transition">{{ $link->name }}</a></li>
          @endforeach
        </ul>
      </div>
      <div class="col-span-2 md:col-span-1">
        <h4 class="tracking-[0.22em] uppercase font-semibold mb-4">Connect</h4>
        <p class="text-brand-muted leading-relaxed mb-4">
          WhatsApp: {{ $store->whatsapp_number }}<br>
          {{ $store->support_email }}
        </p>
        <div class="flex flex-wrap items-center gap-3 *:shrink-0 md:max-[1100px]:max-w-36">
@include('partials.storefront._social-circles')
        </div>
      </div>
    </div>

    <div class="py-6 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left text-[11px] text-brand-muted tracking-wider">
      <p>&copy; {{ date('Y') }} {{ config('storefront.brand.name') }}. All Rights Reserved.</p>
      <p class="uppercase tracking-[0.18em] sm:tracking-[0.2em] text-brand-black font-medium">Payment Method: Cash On Delivery (COD) Only</p>
    </div>
  </div>

  {{-- Giant brand wordmark, revealed on scroll (resources/js/storefront/scroll-reveal.js) --}}
  <div id="footer-brand-trigger" class="w-full overflow-hidden pt-4 pb-2 select-none pointer-events-none" aria-hidden="true">
    <div id="footer-brand-text" class="footer-brand-reveal text-center">
      <span class="block font-serif font-bold uppercase text-[8.4vw] sm:text-[8.8vw] xl:text-[128px] tracking-[0.1em] sm:tracking-[0.12em] leading-[0.92] bg-linear-to-b from-[#141414] via-[#525252] to-[#BDBDBD] bg-clip-text text-transparent">
        {{ config('storefront.brand.name') }}
      </span>
    </div>
  </div>
</footer>
