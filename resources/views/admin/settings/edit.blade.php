@extends('layouts.admin')
@section('title', 'Settings')

@section('content')
  <h1 class="adm-h1 mb-6 sm:hidden">Settings</h1>

  <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6" novalidate autocomplete="off">
    @csrf @method('PUT')

    <section class="adm-card adm-card-pad space-y-5">
      <h2 class="adm-h2">Store</h2>

      <div class="grid gap-5 sm:grid-cols-2">
        <div>
          <label class="adm-label" for="store_name">Store name</label>
          <input id="store_name" name="store_name" @invalid('store_name') class="adm-input" value="{{ old('store_name', $s->store_name) }}" required maxlength="80">
          <x-admin.field-error name="store_name" />
        </div>
        <div>
          <label class="adm-label" for="whatsapp_number">WhatsApp number</label>
          <input id="whatsapp_number" name="whatsapp_number" @invalid('whatsapp_number') class="adm-input" value="{{ old('whatsapp_number', $s->whatsapp_number) }}" placeholder="+92 300 0000000">
          <x-admin.field-error name="whatsapp_number" />
        </div>
        <div class="sm:col-span-2">
          <label class="adm-label" for="support_email">Support email</label>
          <input id="support_email" name="support_email" @invalid('support_email') type="email" class="adm-input" value="{{ old('support_email', $s->support_email) }}">
          <x-admin.field-error name="support_email" />
        </div>
      </div>
    </section>

    <section class="adm-card adm-card-pad space-y-5">
      <h2 class="adm-h2">Shipping &amp; Announcement</h2>
      <div class="grid gap-5 sm:grid-cols-2">
        <div>
          <label class="adm-label" for="free_shipping_threshold">Free shipping from (PKR)</label>
          <input id="free_shipping_threshold" name="free_shipping_threshold" @invalid('free_shipping_threshold') type="number" min="0" class="adm-input" value="{{ old('free_shipping_threshold', $s->free_shipping_threshold) }}" required>
          <x-admin.field-error name="free_shipping_threshold" />
        </div>
        <div>
          <label class="adm-label" for="flat_shipping_fee">Flat fee below threshold (PKR)</label>
          <input id="flat_shipping_fee" name="flat_shipping_fee" @invalid('flat_shipping_fee') type="number" min="0" class="adm-input" value="{{ old('flat_shipping_fee', $s->flat_shipping_fee) }}" required>
          <x-admin.field-error name="flat_shipping_fee" />
        </div>
      </div>
      <p class="adm-muted">The top announcement bar shows only the free-shipping line, built from the threshold above so it always matches checkout:
        <span class="text-ink">“{{ $s->announcement }}”</span></p>
    </section>

    <section class="adm-card adm-card-pad space-y-5">
      <div>
        <h2 class="adm-h2">Tracking <span class="ml-2 bg-wash px-2 py-0.5 text-[9px] tracking-widest text-mute">Optional · deferred · not connected yet</span></h2>
        <p class="adm-muted mt-2">These fields are stored for a later phase. Nothing is sent to Meta or TikTok yet. Tokens are encrypted at rest and never shown in full — leave a token blank to keep the saved one.</p>
      </div>

      <div class="grid gap-5 sm:grid-cols-2">
        <div><label class="adm-label" for="meta_pixel_id">Meta Pixel ID</label><input id="meta_pixel_id" name="meta_pixel_id" @invalid('meta_pixel_id') class="adm-input" value="{{ old('meta_pixel_id', $s->meta_pixel_id) }}"><x-admin.field-error name="meta_pixel_id" /></div>
        <div><label class="adm-label" for="meta_test_event_code">Meta test event code</label><input id="meta_test_event_code" name="meta_test_event_code" @invalid('meta_test_event_code') class="adm-input" value="{{ old('meta_test_event_code', $s->meta_test_event_code) }}"><x-admin.field-error name="meta_test_event_code" /></div>
        <div class="sm:col-span-2">
          <label class="adm-label" for="meta_capi_access_token">Meta CAPI access token</label>
          <input id="meta_capi_access_token" name="meta_capi_access_token" @invalid('meta_capi_access_token') type="password" class="adm-input" autocomplete="new-password" placeholder="{{ $metaMask ?? 'Not set' }}">
          <x-admin.field-error name="meta_capi_access_token" />
          @if ($metaMask)<label class="mt-2 flex items-center gap-2 text-xs text-mute"><input type="checkbox" name="clear_meta_token" value="1" class="accent-ink"> Remove the saved token</label>@endif
        </div>

        <div><label class="adm-label" for="tiktok_pixel_id">TikTok Pixel ID</label><input id="tiktok_pixel_id" name="tiktok_pixel_id" @invalid('tiktok_pixel_id') class="adm-input" value="{{ old('tiktok_pixel_id', $s->tiktok_pixel_id) }}"><x-admin.field-error name="tiktok_pixel_id" /></div>
        <div><label class="adm-label" for="tiktok_test_event_code">TikTok test event code</label><input id="tiktok_test_event_code" name="tiktok_test_event_code" @invalid('tiktok_test_event_code') class="adm-input" value="{{ old('tiktok_test_event_code', $s->tiktok_test_event_code) }}"><x-admin.field-error name="tiktok_test_event_code" /></div>
        <div class="sm:col-span-2">
          <label class="adm-label" for="tiktok_events_api_token">TikTok Events API token</label>
          <input id="tiktok_events_api_token" name="tiktok_events_api_token" @invalid('tiktok_events_api_token') type="password" class="adm-input" autocomplete="new-password" placeholder="{{ $tiktokMask ?? 'Not set' }}">
          <x-admin.field-error name="tiktok_events_api_token" />
          @if ($tiktokMask)<label class="mt-2 flex items-center gap-2 text-xs text-mute"><input type="checkbox" name="clear_tiktok_token" value="1" class="accent-ink"> Remove the saved token</label>@endif
        </div>
      </div>
    </section>

    <button type="submit" class="adm-btn-solid">Save Settings</button>
  </form>
@endsection
