<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\CartService;
use App\Services\OrderService;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function makeCart(int $stock = 5, int $quantity = 2): array
    {
        $product = Product::create([
            'name' => 'Silk Slip Dress',
            'slug' => 'silk-slip-dress',
            'base_price' => 120,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SLIP-IVORY-S',
            'stock' => $stock,
            'is_active' => true,
        ]);

        $cart = Cart::create(['session_id' => session()->getId()]);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);

        return [$cart, $variant];
    }

    protected function payload(): array
    {
        return [
            'name' => 'Layla Haddad',
            'email' => 'layla@example.com',
            'phone' => '0790000000',
            'governorate' => 'Amman',
            'payment_method' => 'cod',
            'shipping_address' => [
                'name' => 'Layla Haddad',
                'phone' => '0790000000',
                'governorate' => 'Amman',
                'city' => 'Abdoun',
                'line1' => '12 Rainbow Street',
            ],
        ];
    }

    public function test_placing_an_order_decrements_stock_and_clears_the_cart(): void
    {
        Mail::fake();
        config(['store.payment_methods.cod' => ['label' => 'Cash on delivery', 'enabled' => true]]);

        [$cart, $variant] = $this->makeCart(stock: 5, quantity: 2);

        $order = app(OrderService::class)->place($this->payload(), $cart);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertSame('pending', $order->status);
        $this->assertSame(240.0, (float) $order->subtotal);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => $order->total]);
        $this->assertSame(-2, StockMovement::where('product_variant_id', $variant->id)->sum('change'));
    }

    public function test_an_order_cannot_be_placed_beyond_available_stock(): void
    {
        Mail::fake();

        [$cart] = $this->makeCart(stock: 1, quantity: 3);

        $this->expectException(ValidationException::class);

        app(OrderService::class)->place($this->payload(), $cart);
    }

    public function test_a_guest_can_open_the_thank_you_page_after_placing_an_order(): void
    {
        Mail::fake();

        [$cart, $variant] = $this->makeCart(stock: 5, quantity: 1);
        $productId = $variant->product_id;

        $this->post(route('cart.add'), [
            'product_id' => $productId,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        $response = $this->post(route('checkout.store'), [
            'name' => 'Amina Guest',
            'email' => 'amina@example.com',
            'phone' => '0791112222',
            'governorate' => 'Amman',
            'city' => 'Abdoun',
            'line1' => '12 Test Street',
            'payment_method' => 'cod',
            'accept_terms' => '1',
        ]);

        $order = Order::latest('id')->firstOrFail();

        $response->assertRedirect(route('checkout.success', $order->number));
        $this->assertNull($order->user_id);

        $this->get(route('checkout.success', $order->number))
            ->assertOk()
            ->assertSee($order->number);

        // A visitor without the session that placed the order still cannot read it.
        $this->flushSession();
        $this->get(route('checkout.success', $order->number))->assertNotFound();
    }

    public function test_cancelling_an_order_returns_stock_only_once(): void
    {
        Mail::fake();

        [$cart, $variant] = $this->makeCart(stock: 5, quantity: 2);
        $orders = app(OrderService::class);
        $order = $orders->place($this->payload(), $cart);

        $this->assertSame(3, $variant->fresh()->stock);

        $orders->transition($order, OrderStatus::Cancelled, 'Customer changed their mind', false);

        $this->assertSame(5, $variant->fresh()->stock);

        $orders->transition($order->fresh(), OrderStatus::Cancelled, null, false);

        $this->assertSame(5, $variant->fresh()->stock);
    }
}
