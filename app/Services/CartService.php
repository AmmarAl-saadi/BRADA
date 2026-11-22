<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const SESSION_KEY = 'cart_id';

    protected ?Cart $resolved = null;

    public function current(): Cart
    {
        if ($this->resolved) {
            return $this->resolved;
        }

        if (Auth::check() && Auth::user()->isCustomer()) {
            $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);

            return $this->resolved = $cart->load(['items.product.images', 'items.variant.color', 'items.variant.size']);
        }

        $cartId = Session::get(self::SESSION_KEY);
        $cart = $cartId ? Cart::find($cartId) : null;

        if (! $cart) {
            $cart = Cart::create(['session_id' => Session::getId()]);
            Session::put(self::SESSION_KEY, $cart->id);
        }

        return $this->resolved = $cart->load(['items.product.images', 'items.variant.color', 'items.variant.size']);
    }

    public function forget(): void
    {
        $this->resolved = null;
    }

    public function add(Product $product, ?int $variantId, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);
        $variant = $this->resolveVariant($product, $variantId);

        if (! $product->variants()->exists()) {
            throw ValidationException::withMessages(['quantity' => __('cart.no_variants')]);
        }

        if ($variant->stock < 1) {
            throw ValidationException::withMessages(['quantity' => __('cart.out_of_stock')]);
        }

        $cart = $this->current();
        $item = $cart->items()->where('product_variant_id', $variant->id)->first();

        $newQuantity = min(($item?->quantity ?? 0) + $quantity, $variant->stock, 20);

        if ($item) {
            $item->update(['quantity' => $newQuantity]);
        } else {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'quantity' => $newQuantity,
            ]);
        }

        $this->forget();

        return $item;
    }

    public function update(int $itemId, int $quantity): void
    {
        $cart = $this->current();
        $item = $cart->items()->findOrFail($itemId);

        if ($quantity <= 0) {
            $item->delete();
            $this->forget();

            return;
        }

        $stock = $item->variant?->stock ?? 0;

        $item->update([
            'quantity' => max(1, min($quantity, max(1, $stock), 20)),
        ]);

        $this->forget();
    }

    public function remove(int $itemId): void
    {
        $this->current()->items()->whereKey($itemId)->delete();
        $this->forget();
    }

    public function clear(): void
    {
        $cart = $this->current();
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
        $this->forget();
    }

    /** Move a guest cart onto the customer account when they sign in. */
    public function mergeGuestCart(): void
    {
        $sessionCartId = Session::get(self::SESSION_KEY);

        if (! $sessionCartId || ! Auth::check()) {
            return;
        }

        $guestCart = Cart::with('items')->find($sessionCartId);
        $userCart = Cart::firstOrCreate(['user_id' => Auth::id()]);

        if ($guestCart && $guestCart->id !== $userCart->id) {
            foreach ($guestCart->items as $item) {
                $existing = $userCart->items()->where('product_variant_id', $item->product_variant_id)->first();

                if ($existing) {
                    $stock = $existing->variant?->stock ?? $existing->quantity;
                    $existing->update(['quantity' => min($existing->quantity + $item->quantity, max(1, $stock))]);
                } else {
                    $userCart->items()->create([
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'quantity' => $item->quantity,
                    ]);
                }
            }

            $guestCart->delete();
        }

        Session::forget(self::SESSION_KEY);
        $this->forget();
    }

    public function count(): int
    {
        try {
            return (int) $this->current()->items->sum('quantity');
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function resolveVariant(Product $product, ?int $variantId): ProductVariant
    {
        $query = $product->variants()->where('is_active', true);

        if ($variantId) {
            $variant = (clone $query)->whereKey($variantId)->first();

            if (! $variant) {
                throw ValidationException::withMessages(['variant' => __('cart.variant_unavailable')]);
            }

            return $variant;
        }

        $variant = $query->orderByDesc('stock')->first();

        if (! $variant) {
            throw ValidationException::withMessages(['variant' => __('cart.variant_unavailable')]);
        }

        return $variant;
    }
}
