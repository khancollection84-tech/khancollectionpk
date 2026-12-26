<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Admin') | Khan Collection Admin</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

  @vite(['resources/css/admin/admin.css', 'resources/js/admin/admin.js'])
</head>
<body class="font-sans antialiased">

  @include('partials.admin.sidebar')
  <div class="adm-scrim no-print fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

  <div class="lg:pl-64">
    @include('partials.admin.topbar')

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
      @if (session('status'))
        <div role="status" class="adm-alert mb-6 flex flex-wrap items-baseline gap-x-4 gap-y-2">
          <span><span class="adm-alert-label">Done</span>{{ session('status') }}</span>
          @if (session('status_link'))
            <a href="{{ session('status_link')['url'] }}" target="_blank" rel="noopener" class="adm-link text-ink">{{ session('status_link')['label'] }}</a>
          @endif
        </div>
      @endif

      {{-- Page-level problems are spelled out; field problems are marked red next to each field. ('status' is shown by the order page.) --}}
      @if ($errors->any() && ! $errors->has('status'))
        <div role="alert" class="adm-alert adm-alert-error mb-6">
          <span class="adm-alert-label">Check</span>{{ $errors->first('shopping') ?: $errors->first('category') ?: $errors->first('color_stock') ?: 'Please fix the highlighted fields and try again.' }}
        </div>
      @endif

      @yield('content')
    </main>
  </div>

</body>
</html>
