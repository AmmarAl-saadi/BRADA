<?php

namespace App\Http\Controllers\Auth;

use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController
{
    public function show()
    {
        return view('store.auth.login', [
            'meta' => ['title' => __('auth.sign_in').' — '.setting('site.name')],
        ]);
    }

    public function login(Request $request, CartService $carts)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if ($user->is_blocked || $user->status !== 'active') {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('auth.blocked'),
            ]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->isStaff()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        $carts->mergeGuestCart();

        return redirect()->intended(route('account.dashboard'))
            ->with('success', __('auth.welcome_back', ['name' => $user->name]));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
