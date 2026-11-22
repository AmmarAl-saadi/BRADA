<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = (array) setting('site.locales', ['en', 'ar']);
        $locale = $request->session()->get('locale')
            ?? auth()->user()?->locale
            ?? setting('site.default_locale', 'en');

        if (! in_array($locale, $supported, true)) {
            $locale = $supported[0] ?? 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
