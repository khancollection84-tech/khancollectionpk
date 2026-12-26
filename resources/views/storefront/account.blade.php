@extends('layouts.app', ['title' => 'My Account'])

@php
  $input = 'w-full border-b border-gray-300 focus:border-brand-black py-2.5 text-sm font-light focus:outline-hidden transition-colors bg-transparent';
  $label = 'block text-[10px] tracking-[0.22em] uppercase font-medium text-brand-charcoal mb-1.5';
  $primary = 'w-full bg-brand-black text-white py-3.5 text-[11px] tracking-[0.26em] uppercase font-medium hover:bg-brand-charcoal transition-all duration-300';
  $currency = config('storefront.shipping.currency');
@endphp

@section('content')
  @if (! $user)
    {{-- ===== Guest: Sign In / Create Account / Forgot ===== --}}
    @php($startTab = $errors->register->any() ? 'register' : 'login')
    <section class="py-10 sm:py-20 px-4 sm:px-8 bg-brand-beige/35 min-h-[78vh] flex items-center justify-center" data-auth data-auth-start="{{ $startTab }}">
      <div class="w-full max-w-[980px] bg-white border border-gray-200 grid grid-cols-1 md:grid-cols-12 overflow-hidden">

        {{-- Visual panel: one portrait per tab (cross-faded by CSS from the selected tab; Forgot keeps the Sign In photo). --}}
        <div class="md:col-span-5 relative h-52 sm:h-64 md:h-auto bg-brand-black overflow-hidden">
          <img src="{{ asset('images/auth/auth-login.jpg') }}" width="1500" height="2000" data-auth-visual="login" loading="eager" decoding="async"
               alt="Model in a cream and rosette-print winter khaddar three-piece with a floral dupatta, in a carved-wood courtyard"
               class="auth-visual absolute inset-0 w-full h-full object-cover object-[50%_26%] md:object-[50%_18%]">
          <img src="{{ asset('images/auth/auth-register.jpg') }}" width="1500" height="2000" data-auth-visual="register" loading="eager" decoding="async"
               alt="Model in a deep plum and magenta floral winter khaddar three-piece with a printed dupatta, in a stone courtyard"
               class="auth-visual absolute inset-0 w-full h-full object-cover object-[50%_26%] md:object-[50%_18%]">
          <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/25 via-30% to-transparent to-60%"></div>
          <div class="absolute bottom-6 left-6 right-6 text-white">
            <p class="text-[9px] tracking-[0.32em] uppercase text-brand-sand mb-1">Winter Khaddar '26</p>
            <h1 class="font-serif text-2xl sm:text-3xl font-normal tracking-[0.08em] uppercase leading-snug">Client Atelier</h1>
          </div>
        </div>

        <div class="md:col-span-7 px-6 py-9 sm:px-12 sm:py-14 flex items-center justify-center">
          <div class="w-full max-w-sm">
            <div class="grid grid-cols-2 border-b border-gray-200 mb-8" role="tablist">
              @foreach (['login' => 'Sign In', 'register' => 'Create Account'] as $key => $text)
                <button type="button" role="tab" data-auth-tab="{{ $key }}" aria-selected="false"
                        class="pb-3.5 text-[11px] tracking-[0.24em] uppercase font-medium border-b-2 border-transparent text-brand-muted hover:text-brand-black transition-all aria-selected:border-brand-black aria-selected:text-brand-black aria-selected:font-semibold">{{ $text }}</button>
              @endforeach
            </div>

            {{-- Sign in --}}
            <form method="POST" action="{{ route('store.login') }}" data-auth-panel="login" class="hidden space-y-6" novalidate>
              @csrf
              <div>
                <h2 class="font-serif text-2xl sm:text-3xl tracking-[0.06em] uppercase font-normal">Welcome Back</h2>
                <p class="text-xs text-brand-muted font-light mt-1">Sign in to view your COD orders and saved outfits.</p>
              </div>
              @if ($errors->login->has('credentials'))
                <div role="alert" class="form-alert">{{ $errors->login->first('credentials') }}</div>
              @endif
              <div>
                <label for="login-email" class="{{ $label }}">Email</label>
                <input type="email" id="login-email" name="email" @invalid('email', 'login') value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com" class="{{ $input }}">
                <x-storefront.field-error name="email" bag="login" />
              </div>
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label for="login-password" class="{{ $label }} mb-0">Password</label>
                  <button type="button" data-auth-tab="forgot" class="text-[10.5px] text-brand-muted hover:text-brand-black underline">Forgot?</button>
                </div>
                <input type="password" id="login-password" name="password" @invalid('password', 'login') required autocomplete="current-password" placeholder="Enter password" class="{{ $input }}">
                <x-storefront.field-error name="password" bag="login" />
              </div>
              <button type="submit" class="{{ $primary }}">Sign In</button>
              <p class="text-center text-xs text-brand-muted pt-1">New here? <button type="button" data-auth-tab="register" class="text-brand-black font-medium underline ml-1 hover:opacity-75">Create Account</button></p>
            </form>

            {{-- Create account --}}
            <form method="POST" action="{{ route('store.register') }}" data-auth-panel="register" class="hidden space-y-5" novalidate>
              @csrf
              <div>
                <h2 class="font-serif text-2xl sm:text-3xl tracking-[0.06em] uppercase font-normal">Create Account</h2>
                <p class="text-xs text-brand-muted font-light mt-1">Register for faster Cash On Delivery orders.</p>
              </div>
              <div>
                <label for="reg-name" class="{{ $label }}">Full Name</label>
                <input type="text" id="reg-name" name="name" @invalid('name', 'register') value="{{ old('name') }}" required autocomplete="name" placeholder="e.g. Ayesha Khan" class="{{ $input }}">
                <x-storefront.field-error name="name" bag="register" />
              </div>
              <div>
                <label for="reg-email" class="{{ $label }}">Email</label>
                <input type="email" id="reg-email" name="email" @invalid('email', 'register') value="{{ $errors->register->any() ? old('email') : '' }}" required autocomplete="email" placeholder="name@example.com" class="{{ $input }}">
                <x-storefront.field-error name="email" bag="register" />
              </div>
              <div>
                <label for="reg-phone" class="{{ $label }}">WhatsApp / Mobile</label>
                <input type="tel" id="reg-phone" name="phone" @invalid('phone', 'register') value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel" placeholder="0300 1234567" class="{{ $input }}">
                <x-storefront.field-error name="phone" bag="register" />
              </div>
              <div>
                <label for="reg-password" class="{{ $label }}">Password</label>
                <input type="password" id="reg-password" name="password" @invalid('password', 'register') required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters, letters &amp; numbers" class="{{ $input }}">
                <x-storefront.field-error name="password" bag="register" />
              </div>
              <button type="submit" class="{{ $primary }}">Create Account</button>
              <p class="text-center text-xs text-brand-muted pt-1">Already have an account? <button type="button" data-auth-tab="login" class="text-brand-black font-medium underline ml-1 hover:opacity-75">Sign In</button></p>
            </form>

            {{-- Forgot password: honest stub until SMTP mail is configured --}}
            <div data-auth-panel="forgot" class="hidden space-y-6">
              <div>
                <h2 class="font-serif text-2xl sm:text-3xl tracking-[0.06em] uppercase font-normal">Reset Password</h2>
                <p class="text-xs text-brand-muted font-light mt-2 leading-relaxed">Automatic password-reset emails are not available yet. Please contact our support team and we will help you regain access to your account.</p>
              </div>
              <div class="bg-brand-beige border-l-2 border-brand-black p-3.5 text-xs text-brand-black leading-relaxed">
                WhatsApp: <a href="{{ $store->whatsapp_url }}" target="_blank" rel="noopener" class="underline font-medium">{{ $store->whatsapp_number }}</a><br>
                Email: <a href="mailto:{{ $store->support_email }}" class="underline font-medium">{{ $store->support_email }}</a>
              </div>
              <a href="{{ $store->whatsapp_url }}" target="_blank" rel="noopener" class="block text-center {{ $primary }}">Message Support On WhatsApp</a>
              <div class="text-center"><button type="button" data-auth-tab="login" class="text-xs text-brand-muted hover:text-brand-black underline">&larr; Back to Sign In</button></div>
            </div>

            <p class="text-center text-[11px] text-brand-muted mt-8 pt-6 border-t border-gray-100">Just checking on a parcel? <a href="{{ route('store.track') }}" class="underline text-brand-black">Track your order</a> &mdash; no account needed.</p>
          </div>
        </div>
      </div>
    </section>
  @else
    {{-- ===== Signed in: dashboard ===== --}}
    <section class="max-w-[1280px] mx-auto px-4 sm:px-8 py-12 sm:py-16">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between border-b border-gray-200 pb-6 mb-8 gap-4 reveal-up">
        <div>
          <p class="text-[10px] tracking-[0.28em] uppercase text-brand-gold mb-1">My Account</p>
          <h1 class="font-serif text-2xl sm:text-4xl tracking-[0.06em] uppercase font-normal">Welcome, {{ $user->name }}</h1>
          <p class="text-xs text-brand-muted mt-1">{{ $user->email }}</p>
        </div>
        <div class="flex items-center gap-3">
          <a href="{{ route('store.collection') }}" class="border border-brand-black px-5 py-2.5 text-[10px] tracking-[0.22em] uppercase hover:bg-brand-black hover:text-white transition">Shop Now</a>
          <form method="POST" action="{{ route('store.account.logout') }}">
            @csrf
            <button type="submit" class="bg-brand-beige text-brand-black px-5 py-2.5 text-[10px] tracking-[0.22em] uppercase hover:bg-gray-200 transition">Sign Out</button>
          </form>
        </div>
      </div>

      @if (session('status'))
        <div role="status" class="mb-6 border-l-2 border-brand-black bg-brand-beige p-3.5 text-xs">{{ session('status') }}</div>
      @endif

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Orders: table on md+, stacked cards on mobile --}}
        <div class="lg:col-span-8">
          <h2 class="text-[11px] tracking-[0.24em] uppercase font-semibold mb-4">My COD Orders</h2>

          @if ($orders->isEmpty())
            <div class="border border-gray-200"><x-storefront.empty-state compact title="No orders yet" message="Your Cash On Delivery orders will appear here." ctaLabel="Start Shopping" :ctaHref="route('store.collection')" /></div>
          @else
            <div class="hidden md:block border border-gray-200">
              <table class="w-full text-left text-xs">
                <thead class="bg-brand-beige text-[10px] tracking-[0.2em] uppercase text-brand-muted border-b border-gray-200">
                  <tr><th class="py-3 px-4">Order</th><th class="py-3 px-4">Placed</th><th class="py-3 px-4">Status</th><th class="py-3 px-4 text-right">Total (COD)</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  @foreach ($orders as $order)
                    <tr>
                      <td class="py-3.5 px-4 font-medium"><a href="{{ route('store.account.order', $order) }}" class="underline hover:text-brand-gold">{{ $order->order_code }}</a><span class="block text-[10.5px] text-brand-muted font-normal">{{ $order->items_count }} {{ $order->items_count === 1 ? 'piece' : 'pieces' }}</span></td>
                      <td class="py-3.5 px-4">{{ $order->placed_at->format('d M Y') }}</td>
                      <td class="py-3.5 px-4"><span class="border border-brand-sand bg-brand-beige px-2 py-0.5 text-[10px] uppercase tracking-wider {{ $order->status === 'cancelled' ? 'text-brand-crimson' : '' }}">{{ $order->status_label }}</span></td>
                      <td class="py-3.5 px-4 text-right font-medium">{{ $currency }} {{ number_format($order->total) }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="md:hidden space-y-3">
              @foreach ($orders as $order)
                <a href="{{ route('store.account.order', $order) }}" class="block border border-gray-200 p-4">
                  <div class="flex justify-between items-start gap-3">
                    <div><p class="font-medium text-sm">{{ $order->order_code }}</p><p class="text-[11px] text-brand-muted">{{ $order->placed_at->format('d M Y') }} &middot; {{ $order->items_count }} {{ $order->items_count === 1 ? 'piece' : 'pieces' }}</p></div>
                    <span class="border border-brand-sand bg-brand-beige px-2 py-0.5 text-[10px] uppercase tracking-wider {{ $order->status === 'cancelled' ? 'text-brand-crimson' : '' }}">{{ $order->status_label }}</span>
                  </div>
                  <p class="text-right text-sm font-medium mt-2">{{ $currency }} {{ number_format($order->total) }}</p>
                </a>
              @endforeach
            </div>
          @endif
        </div>

        {{-- Delivery details + profile --}}
        <div class="lg:col-span-4 space-y-6">
          <div class="bg-brand-beige/70 p-6 border border-gray-200">
            <h3 class="text-[11px] tracking-[0.22em] uppercase font-semibold mb-3">Delivery Details</h3>
            @forelse ($addresses as $address)
              <div class="text-xs text-brand-muted leading-relaxed py-3 {{ $loop->first ? '' : 'border-t border-gray-200' }}">
                <strong class="text-brand-black block">{{ $address->recipient_name }}@if ($address->is_default) <span class="text-[9px] tracking-[0.18em] uppercase text-brand-gold ml-1">Default</span>@endif</strong>
                {{ $address->address }}, {{ $address->area }}, {{ $address->city }}<br>
                Phone: {{ $address->phone }}
                <form method="POST" action="{{ route('store.account.addresses.destroy', $address) }}" class="mt-1">@csrf @method('DELETE')<button type="submit" class="text-[10.5px] underline hover:text-brand-crimson">Remove</button></form>
              </div>
            @empty
              <p class="text-xs text-brand-muted">No saved addresses yet.</p>
            @endforelse

            <details class="mt-4 border-t border-gray-200 pt-3" @if ($errors->address->any()) open @endif>
              <summary class="cursor-pointer text-[10px] tracking-[0.22em] uppercase font-medium">+ Add Address</summary>
              <form method="POST" action="{{ route('store.account.addresses.store') }}" class="mt-4 space-y-4" novalidate>
                @csrf
                @php($oldAddress = fn (string $field, ?string $default = null) => $errors->address->any() ? old($field, $default) : $default)
                @if ($errors->address->has('limit'))<div role="alert" class="form-alert">{{ $errors->address->first('limit') }}</div>@endif
                <div>
                  <input type="text" name="recipient_name" @invalid('recipient_name', 'address') value="{{ $oldAddress('recipient_name', $user->name) }}" required placeholder="Recipient name" aria-label="Recipient name" class="{{ $input }}">
                  <x-storefront.field-error name="recipient_name" bag="address" />
                </div>
                <div>
                  <input type="tel" name="phone" @invalid('phone', 'address') value="{{ $oldAddress('phone', $user->phone) }}" required placeholder="0300 1234567" aria-label="Phone" class="{{ $input }}">
                  <x-storefront.field-error name="phone" bag="address" />
                </div>
                <div>
                  <select name="city" @invalid('city', 'address') required aria-label="City" class="{{ $input }}">
                    <option value="">Select City</option>
                    @foreach (config('storefront.cities') as $city)<option value="{{ $city }}" @selected($oldAddress('city') === $city)>{{ $city }}</option>@endforeach
                  </select>
                  <x-storefront.field-error name="city" bag="address" />
                </div>
                <div>
                  <input type="text" name="area" @invalid('area', 'address') value="{{ $oldAddress('area') }}" required placeholder="Area / Sector / Town" aria-label="Area" class="{{ $input }}">
                  <x-storefront.field-error name="area" bag="address" />
                </div>
                <div>
                  <input type="text" name="address" @invalid('address', 'address') value="{{ $oldAddress('address') }}" required placeholder="Street address &amp; house no." aria-label="Street address" class="{{ $input }}">
                  <x-storefront.field-error name="address" bag="address" />
                </div>
                <button type="submit" class="{{ $primary }}">Save Address</button>
              </form>
            </details>
          </div>

          <div class="border border-gray-200 p-6">
            <h3 class="text-[11px] tracking-[0.22em] uppercase font-semibold mb-3">Profile</h3>
            <form method="POST" action="{{ route('store.account.profile.update') }}" class="space-y-4" novalidate>
              @csrf @method('PUT')
              <div>
                <input type="text" name="name" @invalid('name', 'profile') value="{{ $errors->profile->any() ? old('name', $user->name) : $user->name }}" required aria-label="Full name" class="{{ $input }}">
                <x-storefront.field-error name="name" bag="profile" />
              </div>
              <div>
                <input type="tel" name="phone" @invalid('phone', 'profile') value="{{ $errors->profile->any() ? old('phone', $user->phone) : $user->phone }}" required aria-label="Mobile number" class="{{ $input }}">
                <x-storefront.field-error name="phone" bag="profile" />
              </div>
              <button type="submit" class="w-full border border-brand-black py-3 text-[10px] tracking-[0.24em] uppercase hover:bg-brand-black hover:text-white transition">Update Profile</button>
            </form>
          </div>
        </div>
      </div>
    </section>
  @endif
@endsection
