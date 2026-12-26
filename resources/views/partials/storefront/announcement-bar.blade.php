{{-- Seamless marquee: one cycle (the free-shipping line repeated to fill the bar) is rendered twice; the track slides exactly one cycle (-50%).
     Only the very first item is exposed to assistive tech; every repeat is decorative. --}}
<div class="announce bg-brand-black text-white text-[9.5px] sm:text-[11px] tracking-[0.2em] uppercase py-2.5 relative z-50 overflow-hidden" role="region" aria-label="Announcement">
  <div class="announce-track">
    @foreach (range(1, 2) as $copy)
      <div class="announce-group" @if ($copy === 2) aria-hidden="true" @endif>
        @foreach (range(1, 4) as $repeat)
          @foreach ($store->announcement_items as $item)
            <span class="announce-item" @if ($copy === 2 || $repeat > 1) aria-hidden="true" @endif>{{ $item }}</span>
            <span class="announce-dot" aria-hidden="true">&#9670;</span>
          @endforeach
        @endforeach
      </div>
    @endforeach
  </div>
</div>
