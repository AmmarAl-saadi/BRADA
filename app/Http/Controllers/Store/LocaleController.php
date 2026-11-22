<?php

namespace App\Http\Controllers\Store;

use Illuminate\Http\Request;

class LocaleController
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('store.locales')), 404);

        $request->session()->put('locale', $locale);

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        return redirect()->back(fallback: route('home'));
    }
}
