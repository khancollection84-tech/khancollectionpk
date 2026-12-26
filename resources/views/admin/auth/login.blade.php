<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Sign In | Khan Collection</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  @vite(['resources/css/admin/admin.css', 'resources/js/admin/admin.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-ink px-4 font-sans antialiased">
  <main class="w-full max-w-sm">
    <div class="mb-8 text-center text-white">
      <p class="font-serif text-[30px] font-medium tracking-[0.2em]">KHAN COLLECTION</p>
      <p class="mt-2 text-[10px] tracking-[0.4em] text-faint uppercase">Admin Atelier</p>
    </div>

    <form method="POST" action="{{ route('admin.login.store') }}" class="adm-card adm-card-pad space-y-5" novalidate>
      @csrf
      <h1 class="adm-h2 text-center">Sign In</h1>

      @error('credentials')
        <p role="alert" class="adm-alert adm-alert-error text-xs"><span class="adm-alert-label">Denied</span>{{ $message }}</p>
      @enderror

      <div>
        <label for="email" class="adm-label">Email</label>
        <input id="email" name="email" @invalid('email') type="email" value="{{ old('email') }}" required autocomplete="username" class="adm-input" autofocus>
        <x-admin.field-error name="email" />
      </div>
      <div>
        <label for="password" class="adm-label">Password</label>
        <input id="password" name="password" @invalid('password') type="password" required autocomplete="current-password" class="adm-input">
        <x-admin.field-error name="password" />
      </div>

      <button type="submit" class="adm-btn-solid w-full">Sign In</button>
    </form>

    <p class="mt-6 text-center text-[11px] text-faint">Authorised staff only.</p>
  </main>
</body>
</html>
