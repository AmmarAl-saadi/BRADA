<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;

class ContactMessageController
{
    public function index()
    {
        return view('admin.inbox.index', [
            'messages' => ContactMessage::latest()->paginate(config('store.admin_per_page')),
            'unread' => ContactMessage::where('status', 'unread')->count(),
        ]);
    }

    public function show(ContactMessage $message)
    {
        $message->markRead();

        return view('admin.inbox.show', compact('message'));
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.inbox.index')->with('success', __('admin.message_deleted'));
    }
}
