<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function read(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => now()])->save();

        return back();
    }

    public function unread(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => null])->save();

        return back();
    }

    /** Removes this one message. Messages are not linked to accounts, orders or carts, so nothing else is affected. */
    public function destroy(Request $request, ContactMessage $message): RedirectResponse
    {
        $message->delete();

        // Back to the same filter and page of the inbox (the view sends both).
        return redirect()->route('admin.customers.index', ['tab' => 'messages'] + $request->only('filter', 'page'))
            ->with('status', 'Contact message deleted.');
    }
}
