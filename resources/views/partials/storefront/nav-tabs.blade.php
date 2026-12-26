{{-- Main tabs: All + groups + seasons, straight from the active categories. $activeTab is passed by collection / product pages. --}}
@php $currentTab = $activeTab ?? null; @endphp

<nav aria-label="Primary categories" class="header-tabs border-t border-gray-100 bg-white">
  <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-10 flex items-center justify-center gap-5 sm:gap-10 overflow-x-auto no-scrollbar">
    <a href="{{ route('store.collection') }}"
       @if ($currentTab === 'all') aria-current="page" @endif
       class="main-tab shrink-0 h-full inline-flex items-center text-[10px] sm:text-[11px] tracking-[0.22em] uppercase">All</a>
    @foreach ($nav['tabs'] as $tab)
      <a href="{{ route('store.collection', $tab->slug) }}"
         @if ($currentTab === $tab->slug) aria-current="page" @endif
         class="main-tab shrink-0 h-full inline-flex items-center text-[10px] sm:text-[11px] tracking-[0.22em] uppercase">{{ $tab->name }}</a>
    @endforeach
  </div>
</nav>
