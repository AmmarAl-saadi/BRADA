<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserType;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController
{
    public function show()
    {
        return view('store.auth.register', [
            'meta' => ['title' => __('auth.create_account').' — '.setting('site.name')],
        ]);
    }

    public function store(Request $request, CartService $carts)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'type' => UserType::Customer->value,
            'status' => 'active',
            'locale' => app()->getLocale(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $carts->mergeGuestCart();

        return redirect()->route('account.dashboard')
            ->with('success', __('auth.welcome', ['name' => $user->name]));
    }
}
