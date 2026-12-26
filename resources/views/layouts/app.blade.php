<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ isset($title) ? $title.' | ' : '' }}KHAN COLLECTION</title>

  @php
    $metaTitle = (isset($title) ? $title.' | ' : '').'KHAN COLLECTION';
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: 'Khan Collection — Premium stitched and unstitched Pakistani clothing. Winter Khaddar 3-piece suits, Wash & Wear, and Cash on Delivery nationwide.';
  @endphp
  <meta name="description" content="{{ $metaDescription }}">

  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">

  <meta property="og:type" content="website">
  <meta property="og:site_name" content="KHAN COLLECTION">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:image" content="{{ asset('images/brand/og-share.jpg') }}">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $metaTitle }}">
  <meta name="twitter:description" content="{{ $metaDescription }}">
  <meta name="twitter:image" content="{{ asset('images/brand/og-share.jpg') }}">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

  {{-- Reveal animations hide content only when JS is running (see storefront/animations.css). --}}
  <script>document.documentElement.classList.add('js');</script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-brand-black font-sans antialiased selection:bg-brand-black selection:text-white">

  @include('partials.storefront.announcement-bar')
  @include('partials.storefront.header')

  @unless ($minimalHeader ?? false)
    @include('partials.storefront.menu-drawer')
    @include('partials.storefront.search-overlay')
    @unless ($isAdmin)
      @include('partials.storefront.wishlist-drawer')
      @include('partials.storefront.cart-drawer')
    @endunless
  @endunless

  <main id="main-content">
    @yield('content')
  </main>

  @include('partials.storefront.whatsapp-float')
  @include('partials.storefront.toast')
  @include('partials.storefront.footer')

</body>
</html>
