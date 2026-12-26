<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('code') · @yield('heading') | Khan Collection</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  {{-- Static stylesheet (no Vite, no DB): error pages must render even when the app is unhealthy. --}}
  <link rel="stylesheet" href="{{ asset('css/error-pages.css') }}">
</head>
<body>
  <header><a href="{{ url('/') }}">KHAN COLLECTION</a></header>

  <main>
    <div class="box">
      <div class="code">@yield('code')</div>
      <div class="eyebrow">@yield('eyebrow')</div>
      <h1>@yield('heading')</h1>
      <p>@yield('message')</p>
      <div class="actions">
        @yield('actions')
      </div>
    </div>
  </main>

  <footer>© {{ date('Y') }} Khan Collection · Cash On Delivery nationwide</footer>
</body>
</html>
