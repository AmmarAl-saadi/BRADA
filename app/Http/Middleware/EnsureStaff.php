<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            auth()->guard('web')->logout();
            abort(403, __('admin.no_access'));
        }

        if ($user->must_change_password && ! $request->routeIs('admin.password.*')) {
            return redirect()->route('admin.password.edit')
                ->with('warning', __('admin.change_password_first'));
        }

        return $next($request);
    }
}
