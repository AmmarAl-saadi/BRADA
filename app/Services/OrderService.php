<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusMail;
use App\Mail\OrderPlacedMail;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected PricingService $pricing,
        protected InventoryService $inventory,
        protected CartService $carts,
        protected SettingService $settings,
    ) {}

    /**
     * Create an order from a cart inside a transaction with row locking so two
     * shoppers can never buy the last item twice.
     *
     * @param  array<string, mixed>  $data
     */
    public function place(array $data, Cart $cart): Order
    {
        $cart->load(['items.product', 'items.variant']);

        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => __('checkout.empty_cart')]);
        }

        return DB::transaction(function () use ($data, $cart) {
            $summary = $this->pricing->summary($cart, $cart->coupon_code, $data['governorate'] ?? null);
            $lines = [];

            foreach ($cart->items as $item) {
                if (! $item->product_variant_id) {
                    throw ValidationException::withMessages(['cart' => __('checkout.missing_variant', ['product' => $item->product->name])]);
                }

                $variant = ProductVariant::whereKey($item->product_variant_id)->lockForUpdate()->first();

                if (! $variant || ! $variant->is_active) {
                    throw ValidationException::withMessages(['cart' => __('checkout.unavailable', ['product' => $item->product->name])]);
                }

                if ($variant->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __('checkout.insufficient_stock', ['product' => $item->product->name, 'stock' => $variant->stock]),
                    ]);
                }

                $lines[] = [$item, $variant];
            }

            $order = Order::create([
                'number' => Order::generateNumber(),
                'user_id' => auth()->id(),
                'guest_email' => $data['email'] ?? null,
                'customer_name' => $data['name'],
                'customer_phone' => $data['phone'],
                'status' => OrderStatus::Pending->value,
                'payment_status' => PaymentStatus::Pending->value,
                'payment_method' => $data['payment_method'],
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'shipping_cost' => $summary['shipping_cost'],
                'tax' => $summary['tax'],
                'total' => $summary['total'],
                'currency' => (string) $this->settings->get('currency.code', 'JOD'),
                'coupon_code' => $summary['coupon']?->code,
                'shipping_address' => $data['shipping_address'],
                'billing_address' => $data['billing_address'] ?? $data['shipping_address'],
                'notes' => $data['notes'] ?? null,
                'shipping_method' => $data['shipping_method'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($lines as [$item, $variant]) {
                $price = $variant->price !== null ? (float) $variant->price : (float) $item->product->base_price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $variant->id,
                    'name' => $item->product->name,
                    'sku' => $variant->sku,
                    'color' => $variant->color?->name,
                    'size' => $variant->size?->name,
                    'image' => $item->product->main_image,
                    'price' => $price,
                    'quantity' => $item->quantity,
                    'total' => round($price * $item->quantity, 3),
                ]);

                $this->inventory->decrement($variant, $item->quantity, 'sale', $order->id);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => OrderStatus::Pending->value,
                'note' => __('orders.placed'),
                'user_id' => auth()->id(),
            ]);

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $data['payment_method'],
                'amount' => $summary['total'],
                'status' => PaymentStatus::Pending->value,
                'payload' => ['instructions' => $data['payment_instructions'] ?? null],
            ]);

            if ($summary['coupon']) {
                Coupon::whereKey($summary['coupon']->id)->increment('used_count');
            }

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            $order->load('items');

            $this->send($order, 'placed');

            return $order;
        });
    }

    public function transition(Order $order, OrderStatus $status, ?string $note = null, bool $notify = true): Order
    {
        if ($order->status === $status->value) {
            return $order;
        }

        DB::transaction(function () use ($order, $status, $note) {
            $previous = $order->status;

            $order->update(['status' => $status->value]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $status->value,
                'note' => $note,
                'user_id' => auth()->id(),
            ]);

            if ($status->restocks() && ! in_array($previous, [OrderStatus::Cancelled->value, OrderStatus::Returned->value], true)) {
                $this->inventory->restoreForOrder($order);
                $order->update(['restock_done' => true]);
            }

            if ($status === OrderStatus::Delivered && $order->payment_method === 'cod') {
                $order->update(['payment_status' => PaymentStatus::Paid->value]);
                $order->payments()->latest()->first()?->update(['status' => PaymentStatus::Paid->value]);
            }
        });

        if ($notify) {
            $this->send($order->fresh(), 'status');
        }

        return $order->fresh();
    }

    public function markPaid(Order $order, ?string $transactionId = null): void
    {
        $order->update(['payment_status' => PaymentStatus::Paid->value]);
        $order->payments()->latest()->first()?->update([
            'status' => PaymentStatus::Paid->value,
            'transaction_id' => $transactionId,
        ]);
    }

    public function refund(Order $order, ?string $note = null): void
    {
        $order->update(['payment_status' => PaymentStatus::Refunded->value]);
        $order->payments()->create([
            'gateway' => $order->payment_method,
            'amount' => $order->total,
            'status' => PaymentStatus::Refunded->value,
            'payload' => ['note' => $note],
        ]);
    }

    protected function send(Order $order, string $type): void
    {
        $email = $order->email;

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send($type === 'placed'
                ? new OrderPlacedMail($order)
                : new OrderStatusMail($order));

            $manager = $this->settings->get('site.email');

            if ($type === 'placed' && $manager) {
                Mail::to($manager)->send(new OrderPlacedMail($order, true));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function reorder(Order $order, User $user): void
    {
        foreach ($order->items as $item) {
            $variant = $item->product_variant_id ? ProductVariant::find($item->product_variant_id) : null;

            if (! $variant || $variant->stock < 1 || ! $item->product) {
                continue;
            }

            try {
                $this->carts->add($item->product, $variant->id, $item->quantity);
            } catch (ValidationException) {
                continue;
            }
        }
    }
}
