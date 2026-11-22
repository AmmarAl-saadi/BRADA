<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    protected function cartWithSubtotal(float $price = 100, int $quantity = 1): Cart
    {
        $product = Product::create([
            'name' => 'Wool Wrap Coat',
            'slug' => 'wool-wrap-coat',
            'base_price' => $price,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'COAT-CAMEL-M',
            'stock' => 10,
            'is_active' => true,
        ]);

        $cart = Cart::create(['session_id' => 'test-session']);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);

        return $cart;
    }

    protected function coupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'WELCOME10',
            'name' => 'Welcome 10%',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ], $attributes));
    }

    public function test_a_percentage_coupon_reduces_the_total(): void
    {
        $cart = $this->cartWithSubtotal(100);
        $this->coupon();

        $summary = app(PricingService::class)->summary($cart, 'WELCOME10');

        $this->assertSame(10.0, $summary['discount']);
        $this->assertSame(90.0, $summary['total']);
        $this->assertNull($summary['coupon_error']);
    }

    public function test_a_coupon_below_its_minimum_order_is_rejected(): void
    {
        $cart = $this->cartWithSubtotal(40);
        $this->coupon(['min_order' => 100]);

        $summary = app(PricingService::class)->summary($cart, 'WELCOME10');

        $this->assertNull($summary['coupon']);
        $this->assertNotNull($summary['coupon_error']);
        $this->assertSame(0.0, $summary['discount']);
    }

    public function test_an_expired_coupon_is_rejected(): void
    {
        $cart = $this->cartWithSubtotal(100);
        $this->coupon(['ends_at' => now()->subDay()]);

        $summary = app(PricingService::class)->summary($cart, 'WELCOME10');

        $this->assertNull($summary['coupon']);
        $this->assertNotNull($summary['coupon_error']);
    }

    public function test_codes_are_matched_case_insensitively(): void
    {
        $cart = $this->cartWithSubtotal(100);
        $this->coupon();

        $summary = app(PricingService::class)->summary($cart, ' welcome10 ');

        $this->assertSame('WELCOME10', $summary['coupon']?->code);
    }

    public function test_a_free_shipping_coupon_waives_shipping(): void
    {
        $cart = $this->cartWithSubtotal(100);
        $this->coupon(['code' => 'SHIPFREE', 'type' => 'free_shipping', 'value' => 0]);

        app(\App\Services\SettingService::class)->set('shipping.default_cost', 5);

        $summary = app(PricingService::class)->summary($cart, 'SHIPFREE');

        $this->assertSame(0.0, $summary['shipping_cost']);
        $this->assertTrue($summary['free_shipping']);
    }
}
