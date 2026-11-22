<?php

namespace App\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController
{
    public function edit(Request $request)
    {
        return view('store.account.profile', [
            'user' => $request->user(),
            'meta' => ['title' => __('account.profile').' — '.setting('site.name')],
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['nullable', 'in:en,ar'],
        ]);

        $user->update($data);

        if (! empty($data['locale'])) {
            $request->session()->put('locale', $data['locale']);
        }

        return back()->with('success', __('account.profile_saved'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', __('account.password_changed'));
    }
}
