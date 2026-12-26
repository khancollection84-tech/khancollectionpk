<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\StoreSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SettingController extends Controller
{
    public function edit(): View
    {
        $s = StoreSetting::stored();

        return view('admin.settings.edit', [
            's' => $s,
            'metaMask' => StoreSetting::mask($s->meta_capi_access_token),
            'tiktokMask' => StoreSetting::mask($s->tiktok_events_api_token),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $setting = StoreSetting::stored();
        $data = $request->safe()->except(['meta_capi_access_token', 'tiktok_events_api_token', 'clear_meta_token', 'clear_tiktok_token']);

        // Secrets: a blank submit never overwrites or wipes what is stored; clearing needs the explicit checkbox.
        foreach (['meta_capi_access_token' => 'clear_meta_token', 'tiktok_events_api_token' => 'clear_tiktok_token'] as $field => $clear) {
            if ($request->boolean($clear)) {
                $data[$field] = null;
            } elseif (filled($request->input($field))) {
                $data[$field] = $request->input($field);
            }
        }

        $setting->update($data);

        return back()->with('status', 'Settings saved.');
    }
}
