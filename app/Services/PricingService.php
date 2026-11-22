<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ShippingRate;
use App\Models\ShippingZone;

class PricingService
{
    public function __construct(protected SettingService $settings) {}

    /**
     * Price a cart. Never trust client totals: everything is recomputed here.
     *
     * @return array{subtotal: float, discount: float, shipping_cost: float, tax: float, total: float, coupon: ?Coupon, coupon_error: ?string, free_shipping: bool, shipping_rate: ?ShippingRate, items_count: int}
     */
    public function summary(Cart $cart, ?string $couponCode = null, ?string $governorate = null): array
    {
        $cart->loadMissing(['items.product', 'items.variant']);

        $subtotal = 0.0;
        $itemsCount = 0;

        foreach ($cart->items as $item) {
            $price = $item->variant?->price !== null
                ? (float) $item->variant->price
                : (float) $item->product->base_price;

            $subtotal += $price * $item->quantity;
            $itemsCount += $item->quantity;
        }

        [$coupon, $couponError, $discount] = $this->resolveCoupon($couponCode, $subtotal);

        $shipping = $this->shippingFor($subtotal, $governorate);

        $shippingCost = $shipping['cost'];

        if ($coupon && $coupon->typeEnum() === CouponType::FreeShipping) {
            $shippingCost = 0.0;
        }

        $taxRate = (float) $this->settings->get('tax.rate', 0);
        $taxInclusive = (bool) $this->settings->get('tax.inclusive', false);
        $taxable = max(0, $subtotal - $discount);
        $tax = 0.0;

        if ($taxRate > 0) {
            $tax = $taxInclusive
                ? round($taxable - ($taxable / (1 + $taxRate / 100)), 3)
                : round($taxable * ($taxRate / 100), 3);
        }

        $total = round(max(0, $subtotal - $discount) + $shippingCost + ($taxInclusive ? 0 : $tax), 3);

        return [
            'subtotal' => round($subtotal, 3),
            'discount' => round($discount, 3),
            'shipping_cost' => round($shippingCost, 3),
            'tax' => $tax,
            'total' => $total,
            'coupon' => $coupon,
            'coupon_error' => $couponError,
            'free_shipping' => $coupon?->typeEnum() === CouponType::FreeShipping,
            'shipping_rate' => $shipping['rate'],
            'items_count' => $itemsCount,
        ];
    }

    /**
     * @return array{0: ?Coupon, 1: ?string, 2: float}
     */
    public function resolveCoupon(?string $code, float $subtotal): array
    {
        if (blank($code)) {
            return [null, null, 0.0];
        }

        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon) {
            return [null, __('cart.coupon_invalid'), 0.0];
        }

        if (! $coupon->is_active || $coupon->isExpired()) {
            return [null, __('cart.coupon_expired'), 0.0];
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return [null, __('cart.coupon_not_started'), 0.0];
        }

        if (! $coupon->hasUsesLeft()) {
            return [null, __('cart.coupon_exhausted'), 0.0];
        }

        if ($coupon->min_order && $subtotal < (float) $coupon->min_order) {
            return [null, __('cart.coupon_minimum', ['amount' => money($coupon->min_order)]) , 0.0];
        }

        if (auth()->check() && $coupon->per_user_limit) {
            $used = $coupon->orders()->where('user_id', auth()->id())->count();

            if ($used >= $coupon->per_user_limit) {
                return [null, __('cart.coupon_used'), 0.0];
            }
        }

        return [$coupon, null, $coupon->discountFor($subtotal)];
    }

    /**
     * Pick the cheapest applicable rate for the destination.
     *
     * @return array{cost: float, rate: ?ShippingRate}
     */
    public function shippingFor(float $subtotal, ?string $governorate): array
    {
        $freeOver = (float) $this->settings->get('shipping.free_over', 0);

        if ($freeOver > 0 && $subtotal >= $freeOver) {
            return ['cost' => 0.0, 'rate' => null];
        }

        $zones = ShippingZone::with('rates')->where('is_active', true)->orderBy('position')->get();

        foreach ($zones as $zone) {
            if (! $zone->covers($governorate)) {
                continue;
            }

            $rate = $zone->rates
                ->filter(fn (ShippingRate $r) => $r->appliesTo($subtotal))
                ->sortBy('amount')
                ->first();

            if ($rate) {
                return ['cost' => $rate->costFor($subtotal), 'rate' => $rate];
            }
        }

        return ['cost' => (float) $this->settings->get('shipping.default_cost', 0), 'rate' => null];
    }

    public function taxRate(): float
    {
        return (float) $this->settings->get('tax.rate', 0);
    }

    public function taxLabel(): string
    {
        return (string) $this->settings->get('tax.label', 'Tax');
    }
}
