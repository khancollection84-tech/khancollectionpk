@extends('layouts.app', ['title' => 'Contact'])

@php
  $currency = config('storefront.shipping.currency');
  $input = 'w-full border-b border-gray-300 focus:border-brand-black py-2.5 text-sm font-light focus:outline-hidden transition-colors bg-transparent';
  $label = 'block text-[10px] tracking-[0.22em] uppercase font-medium text-brand-charcoal mb-1.5';
  $faq = 'w-full py-5 flex items-center justify-between text-left text-xs tracking-[0.2em] uppercase font-medium hover:opacity-70 transition';
  $threshold = $currency.' '.number_format($store->free_shipping_threshold);
  $flat = $currency.' '.number_format($store->flat_shipping_fee);
@endphp

@section('content')
  <section class="bg-brand-beige/40 border-b border-gray-200 py-12 sm:py-16 px-4 text-center">
    <div class="reveal-up">
      <p class="text-[11px] tracking-[0.3em] uppercase text-brand-gold mb-2">Client Care</p>
      <h1 class="font-serif text-3xl sm:text-5xl tracking-[0.1em] uppercase font-normal">Contact Us</h1>
    </div>
  </section>

  <div class="max-w-[1200px] mx-auto px-4 sm:px-8 py-12 sm:py-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">

      <div class="lg:col-span-5 space-y-8 reveal-up">
        <div>
          <h2 class="font-serif text-2xl sm:text-3xl tracking-[0.06em] uppercase font-normal mb-2">At Your Service</h2>
          <p class="text-xs sm:text-sm text-brand-muted font-light leading-relaxed">Need help with Cash On Delivery tracking, outfit sizing, or an exchange? Reach out to our team directly.</p>
        </div>

        <div class="divide-y divide-gray-200 border-y border-gray-200">
          <a href="{{ $store->whatsapp_url }}" target="_blank" rel="noopener" class="py-4 flex items-center justify-between group">
            <div>
              <p class="text-[10px] tracking-[0.22em] uppercase text-brand-muted mb-1">WhatsApp Stylist</p>
              <p class="text-sm font-medium group-hover:text-brand-gold transition">{{ $store->whatsapp_number }}</p>
            </div>
            <span class="text-[10px] tracking-[0.2em] uppercase underline text-brand-muted group-hover:text-brand-black">Chat Now</span>
          </a>
          <a href="mailto:{{ $store->support_email }}" class="py-4 flex items-center justify-between group">
            <div>
              <p class="text-[10px] tracking-[0.22em] uppercase text-brand-muted mb-1">Email Support</p>
              <p class="text-sm font-medium group-hover:text-brand-gold transition">{{ $store->support_email }}</p>
            </div>
            <span class="text-[10px] tracking-[0.2em] uppercase underline text-brand-muted group-hover:text-brand-black">Email</span>
          </a>
          <a href="{{ route('store.track') }}" class="py-4 flex items-center justify-between group">
            <div>
              <p class="text-[10px] tracking-[0.22em] uppercase text-brand-muted mb-1">Order Status</p>
              <p class="text-sm font-medium group-hover:text-brand-gold transition">Track your COD order</p>
            </div>
            <span class="text-[10px] tracking-[0.2em] uppercase underline text-brand-muted group-hover:text-brand-black">Track</span>
          </a>
          <div class="py-4">
            <p class="text-[10px] tracking-[0.22em] uppercase text-brand-muted mb-1">Client Care Hours</p>
            <p class="text-xs text-brand-black font-normal">Monday &ndash; Saturday: 10:00 AM &ndash; 8:00 PM (PKT)</p>
            <p class="text-xs text-brand-muted font-light mt-1">Delivering nationwide across Pakistan</p>
          </div>
        </div>
      </div>

      <div class="lg:col-span-7 bg-brand-beige/35 border border-gray-200 p-6 sm:p-10 reveal-up" style="transition-delay: 120ms;" id="message">
        @if (session('contact_sent'))
          <div class="py-10 text-center space-y-3" role="status">
            <p class="text-[10px] tracking-[0.28em] uppercase text-brand-gold">Inquiry Received</p>
            <h3 class="font-serif text-2xl sm:text-3xl tracking-[0.06em] uppercase font-normal">Thank You For Reaching Out</h3>
            <p class="text-xs text-brand-muted font-light max-w-md mx-auto leading-relaxed">Our client concierge has received your message and will respond via WhatsApp or email shortly.</p>
            <div class="pt-3"><a href="{{ route('store.contact') }}" class="inline-block border border-brand-black px-6 py-2.5 text-[10px] tracking-[0.22em] uppercase hover:bg-brand-black hover:text-white transition">Send Another Message</a></div>
          </div>
        @else
          <form method="POST" action="{{ route('store.contact.send') }}" class="space-y-6" novalidate>
            @csrf
            {{-- Honeypot: hidden from people, irresistible to bots --}}
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
              <label for="website">Leave this field empty</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
              <div>
                <label for="c-name" class="{{ $label }}">Full Name *</label>
                <input type="text" id="c-name" name="name" @invalid('name') value="{{ old('name') }}" required autocomplete="name" placeholder="Your name" class="{{ $input }}">
                <x-storefront.field-error name="name" />
              </div>
              <div>
                <label for="c-phone" class="{{ $label }}">WhatsApp / Phone *</label>
                <input type="tel" id="c-phone" name="phone" @invalid('phone') value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel" placeholder="0300 1234567" class="{{ $input }}">
                <x-storefront.field-error name="phone" />
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
              <div>
                <label for="c-email" class="{{ $label }}">Email Address *</label>
                <input type="email" id="c-email" name="email" @invalid('email') value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com" class="{{ $input }}">
                <x-storefront.field-error name="email" />
              </div>
              <div>
                <label for="c-topic" class="{{ $label }}">Inquiry Type</label>
                <select id="c-topic" name="topic" @invalid('topic') class="{{ $input }}">
                  @foreach (config('storefront.contact_topics') as $key => $text)
                    <option value="{{ $key }}" @selected(old('topic', 'order') === $key)>{{ $text }}</option>
                  @endforeach
                </select>
                <x-storefront.field-error name="topic" />
              </div>
            </div>
            <div>
              <label for="c-message" class="{{ $label }}">Message *</label>
              <textarea id="c-message" name="message" @invalid('message') rows="4" required maxlength="2000" placeholder="Write your message or order number (e.g. KC-ABC234)..." class="{{ $input }} resize-none">{{ old('message') }}</textarea>
              <x-storefront.field-error name="message" />
            </div>
            <button type="submit" class="w-full sm:w-auto bg-brand-black text-white px-10 py-3.5 text-[11px] tracking-[0.26em] uppercase font-medium hover:bg-brand-charcoal transition-all duration-300">Send Message</button>
          </form>
        @endif
      </div>
    </div>

    {{-- Policies & FAQ --}}
    <section id="policies" class="mt-20 sm:mt-28 pt-14 border-t border-gray-200 max-w-3xl mx-auto reveal-up">
      <div class="text-center mb-10">
        <p class="text-[11px] tracking-[0.3em] uppercase text-brand-muted mb-2">Good To Know</p>
        <h2 class="font-serif text-2xl sm:text-3xl tracking-[0.1em] uppercase font-normal">Shipping, COD &amp; Policies</h2>
      </div>

      <div class="divide-y divide-gray-200 border-y border-gray-200" data-faq>
        @php
          $items = [
            ['id' => 'shipping', 'title' => 'Shipping & Cash On Delivery (COD) Policy', 'body' => "We offer 100% Cash On Delivery (COD) nationwide across Pakistan — no advance payment is needed. Standard delivery takes 3–5 working days. Shipping is free on orders of {$threshold} and above; a flat {$flat} applies to smaller orders."],
            ['id' => 'returns', 'title' => 'Returns & Exchange Policy', 'body' => 'Unworn, unwashed outfits with original tags and packaging can be exchanged within 7 days of delivery. Contact us on WhatsApp with your order number to start an exchange.'],
            ['id' => 'sizing', 'title' => 'Sizing Guide', 'body' => 'Stitched outfits are available in standard sizes XS, S, M, L and XL. Unstitched outfits are supplied as fabric for you to have tailored as you prefer. The available sizes for each piece are shown on its product page.'],
            ['id' => 'privacy', 'title' => 'Privacy Policy', 'body' => 'Your name, delivery address, and phone number are used strictly for order confirmation, courier dispatch, and customer support. Khan Collection never shares client details with third parties.'],
          ];
        @endphp
        @foreach ($items as $item)
          <div id="{{ $item['id'] }}">
            <button type="button" data-accordion-toggle aria-expanded="false" class="{{ $faq }}">
              <span>{{ $item['title'] }}</span>
              <span class="acc-icon text-lg font-light leading-none">+</span>
            </button>
            <div class="acc-body text-xs text-brand-muted font-light leading-relaxed">{{ $item['body'] }}</div>
          </div>
        @endforeach
      </div>
    </section>
  </div>
@endsection
