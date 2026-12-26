<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>COD Slip {{ $order->order_code }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  @vite(['resources/css/admin/admin.css'])
</head>
<body class="bg-white font-sans text-sm antialiased">
  <main class="mx-auto max-w-2xl px-6 py-8">
    <div class="no-print mb-6 flex justify-between">
      <a href="{{ route('admin.orders.show', $order) }}" class="adm-btn adm-btn-sm">← Back</a>
      <button type="button" onclick="window.print()" class="adm-btn-solid adm-btn-sm">Print</button>
    </div>

    <header class="flex items-end justify-between border-b-2 border-ink pb-4">
      <div>
        <p class="font-serif text-3xl tracking-[0.18em]">KHAN COLLECTION</p>
        <p class="text-[10px] tracking-[0.35em] text-mute uppercase">Cash On Delivery Slip</p>
      </div>
      <div class="text-right">
        <p class="text-xl font-semibold tracking-wide whitespace-nowrap">{{ $order->order_code }}</p>
        <p class="text-xs text-mute">{{ \App\Support\Pkt::fmt($order->placed_at, 'd M Y') }}</p>
      </div>
    </header>

    <section class="grid grid-cols-2 gap-6 border-b py-5">
      <div>
        <p class="adm-label">Deliver To</p>
        <p class="font-medium">{{ $order->customer_name }}</p>
        <p>{{ $order->address }}</p>
        <p>{{ $order->area }}, {{ $order->city }}</p>
        <p class="mt-1 font-medium">{{ $order->phone }}</p>
      </div>
      <div class="text-right">
        <p class="adm-label">Collect On Delivery</p>
        <p class="text-3xl font-medium tracking-tight">PKR {{ number_format($order->total) }}</p>
      </div>
    </section>

    <table class="w-full border-b text-left">
      <thead><tr class="text-[10px] tracking-[0.2em] text-mute uppercase"><th class="py-3">Item</th><th class="py-3">Size</th><th class="py-3 text-center">Qty</th><th class="py-3 text-right">Amount</th></tr></thead>
      <tbody>
        @foreach ($order->items as $i)
          <tr class="border-t"><td class="py-2.5">{{ $i->title }}<span class="block text-xs text-mute">{{ $i->sku }}</span></td>
            <td>{{ ucfirst($i->stitch_type) }} · {{ $i->size }}@if ($i->color_name)<span class="block font-medium">{{ $i->color_name }}</span>@endif</td><td class="text-center">{{ $i->quantity }}</td><td class="text-right">PKR {{ number_format($i->line_total) }}</td></tr>
        @endforeach
      </tbody>
    </table>

    <dl class="ml-auto mt-4 w-64 space-y-1.5">
      <div class="flex justify-between"><dt>Subtotal</dt><dd>PKR {{ number_format($order->subtotal) }}</dd></div>
      <div class="flex justify-between"><dt>Shipping</dt><dd>{{ $order->shipping_fee ? 'PKR '.number_format($order->shipping_fee) : 'Free' }}</dd></div>
      <div class="flex justify-between border-t-2 border-ink pt-2 text-base font-semibold"><dt>Total</dt><dd>PKR {{ number_format($order->total) }}</dd></div>
    </dl>

    @if ($order->notes)<p class="mt-6 border-l-2 border-ink pl-3">Note: {{ $order->notes }}</p>@endif
    <p class="mt-10 text-center text-[11px] text-mute">Thank you for shopping with Khan Collection.</p>
  </main>
</body>
</html>
