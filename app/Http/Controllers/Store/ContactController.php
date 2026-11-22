<?php

namespace App\Http\Controllers\Store;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController
{
    public function show()
    {
        return view('store.contact', [
            'meta' => ['title' => __('contact.title').' — '.setting('site.name')],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $message = ContactMessage::create($data);

        try {
            $to = setting('site.email');
            if ($to) {
                Mail::to($to)->send(new ContactMessageMail($message));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', __('contact.sent'));
    }
}
