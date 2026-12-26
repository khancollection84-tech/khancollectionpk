@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
  <h1 class="adm-h1 mb-6 sm:hidden">Reports</h1>

  <form method="GET" action="{{ route('admin.reports.index') }}" class="adm-card adm-card-pad mb-6 flex flex-wrap items-end gap-4" novalidate>
    <div><label class="adm-label" for="from">From (PKT)</label><input id="from" type="date" name="from" @invalid('from') value="{{ $from }}" class="adm-input"></div>
    <div><label class="adm-label" for="to">To (PKT)</label><input id="to" type="date" name="to" @invalid('to') value="{{ $to }}" class="adm-input"></div>
    <button class="adm-btn-solid" type="submit">Apply</button>
    <a class="adm-btn" href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to]) }}">Export CSV</a>
    <x-admin.field-error name="to" class="w-full" />
    <x-admin.field-error name="from" class="w-full" />
  </form>

  <p class="adm-muted mb-3">Revenue, average order value, daily totals and top products exclude cancelled orders. Cancelled orders appear in the status breakdown only.</p>

  <div class="adm-kpis">
    <div class="adm-kpi"><p class="adm-micro">Orders</p><p class="adm-kpi-value">{{ $r['totals']['orders'] }}</p></div>
    <div class="adm-kpi"><p class="adm-micro">COD Revenue</p><p class="adm-kpi-value">PKR {{ number_format($r['totals']['revenue']) }}</p></div>
    <div class="adm-kpi"><p class="adm-micro">Avg Order</p><p class="adm-kpi-value">PKR {{ number_format($r['totals']['aov']) }}</p></div>
    <div class="adm-kpi"><p class="adm-micro">Cancelled</p><p class="adm-kpi-value">{{ $r['cancelled'] }}</p></div>
  </div>

  <div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="adm-card">
      <h2 class="adm-h2 border-b px-5 py-4">Status Breakdown</h2>
      @foreach (['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'] as $s)
        <div class="flex items-center justify-between border-b px-5 py-3 last:border-0">
          <span class="adm-chip adm-chip-{{ $s }}">{{ $s }}</span>
          <span class="text-sm">{{ $r['statuses'][$s]->orders ?? 0 }} orders · PKR {{ number_format((int) ($r['statuses'][$s]->total ?? 0)) }}</span>
        </div>
      @endforeach
    </section>

    <section class="adm-card">
      <h2 class="adm-h2 border-b px-5 py-4">Top Products</h2>
      @forelse ($r['top'] as $t)
        <div class="flex items-center justify-between gap-3 border-b px-5 py-3 last:border-0">
          <div class="min-w-0"><p class="truncate text-sm">{{ $t->title }}</p><p class="adm-muted">{{ $t->sku }}</p></div>
          <p class="shrink-0 text-right text-sm">{{ $t->qty }} sold<span class="adm-muted block">PKR {{ number_format((int) $t->revenue) }}</span></p>
        </div>
      @empty
        <p class="px-5 py-10 text-center text-sm text-mute">No sales in this range.</p>
      @endforelse
    </section>
  </div>

  @php $maxDaily = (int) collect($r['daily'])->max('revenue'); @endphp
  <section class="adm-card mt-6">
    <h2 class="adm-h2 border-b px-5 py-4">Daily Totals (PKT)</h2>
    @forelse ($r['daily'] as $day)
      <div class="border-b px-5 py-3 text-sm last:border-0">
        <div class="flex items-center justify-between">
          <span>{{ \Illuminate\Support\Carbon::parse($day->day)->format('D, d M Y') }}</span>
          <span>{{ $day->orders }} orders · PKR {{ number_format((int) $day->revenue) }}</span>
        </div>
        <div class="adm-bar-track mt-2" aria-hidden="true"><div class="adm-bar" style="width: {{ $maxDaily > 0 ? max(2, round($day->revenue / $maxDaily * 100)) : 0 }}%"></div></div>
      </div>
    @empty
      <p class="px-5 py-10 text-center text-sm text-mute">No orders in this range.</p>
    @endforelse
  </section>
@endsection
