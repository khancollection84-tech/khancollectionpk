<header class="no-print sticky top-0 z-20 flex items-center gap-3 border-b bg-white px-4 py-3 sm:px-6 lg:px-10">
  <button type="button" data-sidebar-toggle class="-ml-1 p-2 lg:hidden" aria-label="Open menu">
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
  </button>

  <p class="hidden font-serif text-[28px] leading-none font-medium tracking-[0.01em] text-ink sm:block">@yield('title', 'Admin')</p>

  <div class="ml-auto flex items-center gap-3 xl:gap-5">
    {{-- Live PKT clock: JS ticks every second; the server-rendered text is the no-JS fallback. --}}
    <span data-pkt-clock class="hidden min-w-38 text-[11px] font-medium tracking-[0.14em] text-balance text-mute uppercase md:inline">{{ $adminNowPkt }} PKT</span>

    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" data-bell data-count-url="{{ route('admin.orders.pending-count') }}"
       class="relative p-2" aria-label="{{ $adminUnreadOrders > 0 ? $adminUnreadOrders.' new orders' : 'No new orders' }}">
      <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8zM10 20a2 2 0 004 0"/></svg>
      <span data-bell-count class="absolute -top-0.5 -right-0.5 min-w-4 bg-ink px-1 text-center text-[10px] leading-4 font-semibold text-white {{ $adminUnreadOrders > 0 ? '' : 'hidden' }}">{{ $adminUnreadOrders > 99 ? '99+' : $adminUnreadOrders }}</span>
    </a>

    <a href="{{ route('store.home') }}" target="_blank" rel="noopener" class="adm-btn adm-btn-sm hidden whitespace-nowrap sm:inline-flex">View Storefront ↗</a>

    <span class="hidden text-xs text-mute lg:inline">{{ auth()->user()->name }}</span>

    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <button type="submit" class="adm-btn adm-btn-sm whitespace-nowrap">Sign Out</button>
    </form>
  </div>
</header>
