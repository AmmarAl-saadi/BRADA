<?php

namespace App\Http\Controllers\Account;

use Illuminate\Http\Request;

class DashboardController
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('store.account.dashboard', [
            'user' => $user,
            'recentOrders' => $user->orders()->with('items')->latest()->limit(3)->get(),
            'stats' => [
                'orders' => $user->orders()->count(),
                'spent' => $user->orders()->where('status', 'delivered')->sum('total'),
                'wishlist' => $user->wishlist()->count(),
            ],
            'defaultAddress' => $user->defaultAddress(),
            'meta' => ['title' => __('account.dashboard').' — '.setting('site.name')],
        ]);
    }
}
