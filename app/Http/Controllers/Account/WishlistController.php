<?php

namespace App\Http\Controllers\Account;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController
{
    public function index(Request $request)
    {
        $products = collect();

        if ($request->user()) {
            $products = Product::published()
                ->with('images')
                ->whereIn('id', $request->user()->wishlist()->pluck('product_id'))
                ->get();
        }

        return view('store.account.wishlist', [
            'products' => $products,
            'meta' => ['title' => __('account.wishlist').' — '.setting('site.name')],
        ]);
    }

    public function toggle(Request $request, Product $product)
    {
        if (! $request->user()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('wishlist.login')], 401);
            }

            return redirect()->route('login')->with('warning', __('wishlist.login'));
        }

        $existing = Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            Wishlist::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
            $added = true;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'added' => $added,
                'message' => $added ? __('wishlist.added') : __('wishlist.removed'),
            ]);
        }

        return back()->with('success', $added ? __('wishlist.added') : __('wishlist.removed'));
    }
}
