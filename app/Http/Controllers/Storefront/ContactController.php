<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('storefront.contact');
    }

    public function send(ContactMessageRequest $request): RedirectResponse
    {
        // A filled honeypot is a bot: answer exactly like a success but store nothing.
        if (! $request->filled('website')) {
            ContactMessage::query()->create([
                ...$request->safe()->only(['name', 'phone', 'email', 'topic', 'message']),
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()->route('store.contact')->with('contact_sent', true);
    }
}
