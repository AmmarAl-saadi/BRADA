<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = (bool) setting('maintenance.enabled', false);

        if (! $enabled) {
            return $next($request);
        }

        if (auth()->check() && auth()->user()->isStaff()) {
            return $next($request);
        }

        if ($request->routeIs('store.maintenance')) {
            return $next($request);
        }

        return response()->view('store.maintenance', [], 503);
    }
}
