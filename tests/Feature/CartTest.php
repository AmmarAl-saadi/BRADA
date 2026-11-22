<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function product(int $stock = 5, float $price = 25): array
    {
        $product = Product::create([
            'name' => 'Cashmere Crewneck',
            'slug' => 'cashmere-crewneck',
            'base_price' => $price,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'CREW-'.$stock,
            'stock' => $stock,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }

    public function test_a_shopper_can_add_a_variant_to_the_cart(): void
    {
        [$product, $variant] = $this->product(stock: 5);

        $item = app(CartService::class)->add($product, $variant->id, 2);

        $this->assertSame(2, $item->quantity);
        $this->assertSame($variant->id, $item->product_variant_id);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_quantity_is_capped_by_available_stock(): void
    {
        [$product, $variant] = $this->product(stock: 3);

        $item = app(CartService::class)->add($product, $variant->id, 10);

        $this->assertSame(3, $item->quantity);
    }

    public function test_adding_the_same_variant_twice_merges_the_lines(): void
    {
        [$product, $variant] = $this->product(stock: 10);
        $carts = app(CartService::class);

        $carts->add($product, $variant->id, 1);
        $carts->add($product, $variant->id, 2);

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(3, Cart::first()->items()->first()->quantity);
    }

    public function test_an_out_of_stock_variant_cannot_be_added(): void
    {
        [$product, $variant] = $this->product(stock: 0);

        $this->expectException(ValidationException::class);

        app(CartService::class)->add($product, $variant->id, 1);
    }

    public function test_updating_to_zero_removes_the_line(): void
    {
        [$product, $variant] = $this->product(stock: 5);
        $carts = app(CartService::class);
        $item = $carts->add($product, $variant->id, 2);

        $carts->update($item->id, 0);

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_the_cart_route_stores_the_bag_in_the_session(): void
    {
        [$product, $variant] = $this->product(stock: 4);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertNotNull(Session::get(CartService::SESSION_KEY));
        $this->assertSame(2, Cart::first()->items()->sum('quantity'));
    }
}
