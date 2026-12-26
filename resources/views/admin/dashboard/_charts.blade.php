{{-- Orders and Sales over time. Figures come from ReportService::trends(); drawing lives in resources/js/admin/charts.js. --}}
<section class="mt-8" data-dashboard-charts data-default="30d" data-trends="{{ json_encode($trends) }}" aria-label="Orders and sales over time">
  <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
    <h2 class="adm-h2">Orders &amp; Sales</h2>
    <div class="adm-tabs" role="group" aria-label="Chart range">
      @foreach (['7d' => '7 Days', '30d' => '30 Days', '12m' => '12 Months'] as $key => $label)
        <button type="button" data-range="{{ $key }}" aria-pressed="{{ $key === '30d' ? 'true' : 'false' }}" class="adm-tab {{ $key === '30d' ? 'is-active' : '' }}">{{ $label }}</button>
      @endforeach
    </div>
  </div>

  <div class="grid gap-6 lg:grid-cols-2">
    <div class="adm-card adm-card-pad min-w-0" data-chart="orders">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h3 class="adm-micro">Orders</h3>
          <p class="mt-2 text-[26px] leading-none font-medium tracking-tight text-ink" data-figure>&nbsp;</p>
          <p class="adm-muted mt-2" data-note>&nbsp;</p>
        </div>
        <ul class="flex gap-4 text-[11px] text-dim">
          <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 bg-ink" aria-hidden="true"></span>Active</li>
          <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 bg-faint" aria-hidden="true"></span>Cancelled</li>
        </ul>
      </div>
      <div class="relative mt-5 h-56 sm:h-64" data-plot><canvas role="img"></canvas></div>
      <p class="mt-5 flex h-56 items-center justify-center border border-dashed border-line-strong text-sm text-mute sm:h-64" data-empty hidden>No orders in this period.</p>
    </div>

    <div class="adm-card adm-card-pad min-w-0" data-chart="sales">
      <h3 class="adm-micro">Sales · COD</h3>
      <p class="mt-2 text-[26px] leading-none font-medium tracking-tight text-ink" data-figure>&nbsp;</p>
      <p class="adm-muted mt-2" data-note>&nbsp;</p>
      <div class="relative mt-5 h-56 sm:h-64" data-plot><canvas role="img"></canvas></div>
      <p class="mt-5 flex h-56 items-center justify-center border border-dashed border-line-strong text-sm text-mute sm:h-64" data-empty hidden>No delivered orders in this period.</p>
    </div>
  </div>
  <p class="adm-muted mt-3">Sales: delivered orders only, shown on the date the order was placed, delivery fees included. Days follow Pakistan time.</p>
</section>
