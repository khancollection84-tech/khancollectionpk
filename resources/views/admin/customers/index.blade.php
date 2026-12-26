@extends('layouts.admin')
@section('title', 'Customers')

@section('content')
  <h1 class="adm-h1 mb-6 sm:hidden">Customers</h1>

  {{-- Tabs keep the sidebar at 8 items: accounts · guest COD buyers · contact inbox --}}
  <div class="adm-tabs mb-6" role="tablist">
    @php
      $tabsDef = [
        'accounts' => ['Accounts', $tabCounts['accounts']],
        'guests' => ['Guest Buyers', $tabCounts['guests']],
        'messages' => ['Contact Messages', null],
      ];
    @endphp
    @foreach ($tabsDef as $key => [$label, $count])
      <a href="{{ route('admin.customers.index', ['tab' => $key]) }}" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
         class="adm-tab {{ $tab === $key ? 'is-active' : '' }}">
        {{ $label }}
        @if ($key === 'messages')
          @if ($tabCounts['unread'] > 0)<span class="adm-tab-count" aria-label="{{ $tabCounts['unread'] }} unread">{{ $tabCounts['unread'] }}</span>@endif
        @else
          <span class="adm-tab-count">{{ $count }}</span>
        @endif
      </a>
    @endforeach
  </div>

  @if ($tab !== 'messages')
    <form method="GET" class="mb-6 flex gap-2 sm:max-w-md">
      <input type="hidden" name="tab" value="{{ $tab }}">
      <input type="search" name="q" value="{{ $q }}" placeholder="Search name, phone{{ $tab === 'accounts' ? ' or email' : '' }}…" class="adm-input" aria-label="Search customers">
      <button class="adm-btn shrink-0" type="submit">Search</button>
    </form>
  @endif

  {{-- ACCOUNTS --}}
  @if ($tab === 'accounts')
    <p class="adm-muted mb-3">Lifetime COD totals exclude cancelled orders.</p>
    <div class="adm-card hidden overflow-x-auto md:block">
      <table class="adm-table">
        <thead><tr><th>Customer</th><th>Phone</th><th class="text-right">Orders</th><th class="text-right">Lifetime COD</th><th>Joined (PKT)</th></tr></thead>
        <tbody>
          @forelse ($customers as $c)
            <tr><td>{{ $c->name }}<span class="adm-muted block">{{ $c->email }}</span></td><td>{{ $c->phone ?: '—' }}</td>
              <td class="text-right">{{ $c->orders_count }}</td><td class="text-right">PKR {{ number_format((int) $c->lifetime_total) }}</td>
              <td class="adm-muted">{{ \App\Support\Pkt::fmt($c->created_at, 'd M Y') }}</td></tr>
          @empty
            <tr><td colspan="5" class="py-12 text-center text-mute">No registered customers yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="space-y-3 md:hidden">
      @forelse ($customers as $c)
        <div class="adm-card p-4">
          <p class="font-medium">{{ $c->name }}</p>
          <p class="adm-muted">{{ $c->email }}{{ $c->phone ? ' · '.$c->phone : '' }}</p>
          <p class="mt-2 flex justify-between text-sm"><span>{{ $c->orders_count }} {{ Str::plural('order', $c->orders_count) }}</span><span>PKR {{ number_format((int) $c->lifetime_total) }}</span></p>
        </div>
      @empty
        <p class="adm-card px-4 py-10 text-center text-sm text-mute">No registered customers yet.</p>
      @endforelse
    </div>
    {{ $customers->links('partials.admin.pagination') }}
  @endif

  {{-- GUEST BUYERS (orders without an account, grouped by normalised phone) --}}
  @if ($tab === 'guests')
    <p class="adm-muted mb-3">Guest COD shoppers, grouped by phone number. Totals exclude cancelled orders.</p>
    <div class="adm-card hidden overflow-x-auto md:block">
      <table class="adm-table">
        <thead><tr><th>Buyer</th><th>City</th><th class="text-right">Orders</th><th class="text-right">Lifetime COD</th><th>Last order (PKT)</th><th></th></tr></thead>
        <tbody>
          @forelse ($guests as $g)
            <tr><td>{{ $g->name }}<span class="adm-muted block">{{ $g->phone }}</span></td><td>{{ $g->city }}</td>
              <td class="text-right">{{ $g->orders }}</td><td class="text-right">PKR {{ number_format((int) $g->lifetime) }}</td>
              <td class="adm-muted">{{ \App\Support\Pkt::fmt(\Illuminate\Support\Carbon::parse($g->last_at, 'UTC'), 'd M Y, h:i A') }}</td>
              <td class="text-right"><a class="adm-btn adm-btn-sm" href="{{ route('admin.orders.index', ['q' => $g->phone_normalized]) }}">Orders</a></td></tr>
          @empty
            <tr><td colspan="6" class="py-12 text-center text-mute">No guest orders yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="space-y-3 md:hidden">
      @forelse ($guests as $g)
        <a href="{{ route('admin.orders.index', ['q' => $g->phone_normalized]) }}" class="adm-card block p-4">
          <p class="font-medium">{{ $g->name }}</p>
          <p class="adm-muted">{{ $g->phone }} · {{ $g->city }}</p>
          <p class="mt-2 flex justify-between text-sm"><span>{{ $g->orders }} {{ Str::plural('order', $g->orders) }}</span><span>PKR {{ number_format((int) $g->lifetime) }}</span></p>
        </a>
      @empty
        <p class="adm-card px-4 py-10 text-center text-sm text-mute">No guest orders yet.</p>
      @endforelse
    </div>
    {{ $guests->links('partials.admin.pagination') }}
  @endif

  {{-- CONTACT MESSAGES --}}
  @if ($tab === 'messages')
    @php
      // Where Delete returns to: same filter, same page (one back when this was the last message on it).
      $page = $messages->currentPage() - ($messages->count() === 1 ? 1 : 0);
      $return = array_filter(['filter' => request('filter') === 'unread' ? 'unread' : null, 'page' => $page > 1 ? $page : null]);
    @endphp
    <div class="adm-tabs mb-4">
      <a href="{{ route('admin.customers.index', ['tab' => 'messages']) }}" class="adm-tab {{ request('filter') !== 'unread' ? 'is-active' : '' }}">All</a>
      <a href="{{ route('admin.customers.index', ['tab' => 'messages', 'filter' => 'unread']) }}" class="adm-tab {{ request('filter') === 'unread' ? 'is-active' : '' }}">Unread ({{ $tabCounts['unread'] }})</a>
    </div>

    <div class="space-y-3">
      @forelse ($messages as $m)
        @php
          $wa = \App\Support\Phone::normalize((string) $m->phone);
          $deleteUrl = route('admin.messages.destroy', ['message' => $m] + $return);
        @endphp
        <article class="adm-card group relative {{ $m->read_at ? '' : 'border-l-2 border-l-ink' }}">
          <details>
            <summary class="flex list-none items-start justify-between gap-3 p-4 sm:p-5">
              <div class="min-w-0">
                <p class="font-medium break-words">{{ $m->name }} @unless ($m->read_at)<span class="adm-chip adm-chip-new ml-1">Unread</span>@endunless</p>
                <p class="adm-muted truncate">{{ config('storefront.contact_topics.'.$m->topic, $m->topic) }} · {{ Str::limit($m->message, 80) }}</p>
              </div>
              <span class="adm-muted shrink-0">{{ \App\Support\Pkt::fmt($m->created_at, 'd M, h:i A') }}</span>
            </summary>

            <div class="space-y-4 border-t px-4 py-4 sm:px-5">
              <p class="adm-muted">{{ $m->email }}{{ $m->phone ? ' · '.$m->phone : '' }} · {{ \App\Support\Pkt::fmt($m->created_at) }} PKT</p>
              <p class="text-sm leading-relaxed whitespace-pre-line break-words">{{ $m->message }}</p>

              <div class="flex flex-wrap gap-2">
                <a class="adm-btn adm-btn-sm" href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: your Khan Collection enquiry') }}">Reply by Email</a>
                @if ($wa)<a class="adm-btn adm-btn-sm" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">Reply on WhatsApp</a>@endif
                <form method="POST" action="{{ route($m->read_at ? 'admin.messages.unread' : 'admin.messages.read', $m) }}">
                  @csrf @method('PATCH')
                  <button class="adm-btn-solid adm-btn-sm" type="submit">{{ $m->read_at ? 'Mark Unread' : 'Mark Read' }}</button>
                </form>
                <button type="button" class="adm-btn-danger adm-btn-sm" data-modal-open="delete-message" data-action="{{ $deleteUrl }}" data-name="{{ $m->name }}">Delete</button>
              </div>
            </div>
          </details>
          {{-- Quick delete on the closed row, under the date. Outside <summary>, so it never opens the message; the open message has its own button. --}}
          <button type="button" class="adm-link absolute top-8 right-2 p-2 group-has-open:hidden sm:top-9 sm:right-3" data-modal-open="delete-message" data-action="{{ $deleteUrl }}" data-name="{{ $m->name }}" aria-label="Delete message from {{ $m->name }}">Delete</button>
        </article>
      @empty
        <p class="adm-card px-4 py-10 text-center text-sm text-mute">No messages{{ request('filter') === 'unread' ? ' to read' : ' yet' }}.</p>
      @endforelse
    </div>
    {{ $messages->links('partials.admin.pagination') }}
    @include('admin.customers._delete-message-modal')
  @endif
@endsection
