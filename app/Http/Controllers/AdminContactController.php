<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminContactController extends Controller
{
    public function index(): View
    {
        $perPage = (int) Setting::getValue('admin_items_per_page', 15);
        $perPage = in_array($perPage, [10, 15, 20, 50], true) ? $perPage : 15;

        return view('admin.contacts', [
            'messages' => ContactMessage::query()->latest()->paginate($perPage),
            'unreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(ContactMessage $contactMessage): RedirectResponse
    {
        if ($contactMessage->read_at === null) {
            $contactMessage->forceFill(['read_at' => now()])->save();
        }

        return back()->with('success', 'Message marked as read.');
    }
}
