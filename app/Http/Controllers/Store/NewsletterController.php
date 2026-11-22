<?php

namespace App\Http\Controllers\Store;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsletterController
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
        ]);

        NewsletterSubscriber::firstOrCreate(
            ['email' => strtolower($data['email'])],
            ['status' => 'subscribed', 'token' => Str::random(40)],
        );

        return back()->with('success', __('newsletter.subscribed'));
    }
}
