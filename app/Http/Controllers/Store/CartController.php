<?php

namespace App\Http\Controllers\Store;

use App\Models\Product;
use App\Services\CartService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController
{
    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
    ) {}

    public function index(Request $request)
    {
        $cart = $this->carts->current();

        return view('store.cart', [
            'cart' => $cart,
            'summary' => $this->pricing->summary($cart, $cart->coupon_code, $request->session()->get('shipping_governorate')),
            'governorates' => config('store.governorates'),
            'meta' => ['title' => __('cart.title').' — '.setting('site.name')],
        ]);
    }

    public function mini(): JsonResponse
    {
        $cart = $this->carts->current();
        $summary = $this->pricing->summary($cart, $cart->coupon_code);

        return response()->json([
            'count' => $cart->items->sum('quantity'),
            'subtotal' => money($summary['subtotal']),
            'html' => view('store.partials.mini-cart-items', ['cart' => $cart, 'summary' => $summary])->render(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $product = Product::published()->findOrFail($data['product_id']);

        $this->carts->add($product, $data['variant_id'] ?? null, (int) ($data['quantity'] ?? 1));

        if ($request->expectsJson()) {
            $cart = $this->carts->current();

            return response()->json([
                'count' => $cart->items->sum('quantity'),
                'message' => __('cart.added'),
            ]);
        }

        return back()->with('success', __('cart.added'));
    }

    public function update(Request $request, int $item)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:20']]);

        $this->carts->update($item, (int) $data['quantity']);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', __('cart.updated'));
    }

    public function remove(Request $request, int $item)
    {
        $this->carts->remove($item);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', __('cart.removed'));
    }

    public function coupon(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $cart = $this->carts->current();
        $summary = $this->pricing->summary($cart, $data['code']);

        if ($summary['coupon_error']) {
            return back()->withErrors(['code' => $summary['coupon_error']]);
        }

        $cart->update(['coupon_code' => $summary['coupon']->code]);

        return back()->with('success', __('cart.coupon_applied'));
    }

    public function removeCoupon()
    {
        $this->carts->current()->update(['coupon_code' => null]);

        return back()->with('success', __('cart.coupon_removed'));
    }

    public function shippingEstimate(Request $request): JsonResponse
    {
        $data = $request->validate(['governorate' => ['nullable', 'string', 'max:60']]);
        $request->session()->put('shipping_governorate', $data['governorate'] ?? null);

        $summary = $this->pricing->summary($this->carts->current(), null, $data['governorate'] ?? null);

        return response()->json([
            'shipping' => money($summary['shipping_cost']),
            'total' => money($summary['total']),
        ]);
    }
}
