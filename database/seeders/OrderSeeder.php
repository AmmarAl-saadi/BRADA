<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserType;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = collect([
            ['Layla Haddad', 'layla@example.com', 'Amman', ['VIP']],
            ['Omar Nasser', 'omar@example.com', 'Irbid', []],
            ['Rana Khalil', 'rana@example.com', 'Aqaba', []],
            ['Sami Bustami', 'sami@example.com', 'Zarqa', ['Wholesale']],
            ['Dana Farah', 'dana@example.com', 'Amman', []],
            ['Yousef Masri', 'yousef@example.com', 'Madaba', []],
        ])->map(fn ($row, $i) => tap(User::firstOrCreate(
            ['email' => $row[1]],
            [
                'name' => $row[0],
                'password' => Hash::make('password'),
                'type' => UserType::Customer->value,
                'status' => 'active',
                'phone' => '+962 79 000 00'.(10 + $i),
                'email_verified_at' => now(),
                'tags' => $row[3],
                'created_at' => now()->subDays(60 - $i * 7),
            ],
        ), function (User $user) use ($row) {
            if ($user->addresses()->doesntExist()) {
                Address::create([
                    'user_id' => $user->id,
                    'label' => 'Home',
                    'name' => $user->name,
                    'phone' => $user->phone ?? '+962 79 000 0000',
                    'governorate' => $row[2],
                    'city' => $row[2],
                    'line1' => '12 Rainbow Street',
                    'is_default' => true,
                ]);
            }
        }));

        if (Order::exists()) {
            return;
        }

        $statuses = [
            OrderStatus::Delivered, OrderStatus::Delivered, OrderStatus::Delivered,
            OrderStatus::Shipped, OrderStatus::Packed, OrderStatus::Confirmed,
            OrderStatus::Pending, OrderStatus::Cancelled,
        ];

        $variants = ProductVariant::with('product', 'color', 'size')->where('stock', '>', 0)->get();
        $coupon = Coupon::where('code', 'WELCOME10')->first();

        foreach (range(1, 24) as $i) {
            $customer = $customers[$i % $customers->count()];
            $status = $statuses[$i % count($statuses)];
            $placedAt = now()->subDays(24 - $i)->setHour(9 + ($i % 10));

            $picked = $variants->random(min(3, $variants->count()));
            $subtotal = 0.0;
            $lines = [];

            foreach ($picked as $variant) {
                $quantity = 1 + ($i % 2);
                $price = $variant->price !== null ? (float) $variant->price : (float) $variant->product->base_price;
                $total = round($price * $quantity, 3);
                $subtotal += $total;

                $lines[] = [
                    'variant' => $variant,
                    'price' => $price,
                    'quantity' => $quantity,
                    'total' => $total,
                ];
            }

            $discount = $i % 4 === 0 ? round($subtotal * 0.1, 3) : 0;
            $shipping = $subtotal - $discount >= 50 ? 0 : 3.5;

            $address = [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'governorate' => $customer->addresses()->first()?->governorate ?? 'Amman',
                'city' => $customer->addresses()->first()?->city ?? 'Amman',
                'line1' => '12 Rainbow Street',
                'line2' => null,
            ];

            $order = Order::create([
                'number' => sprintf('BRD-26-%04d', $i),
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'status' => $status->value,
                'payment_status' => in_array($status, [OrderStatus::Delivered, OrderStatus::Shipped], true)
                    ? PaymentStatus::Paid->value
                    : PaymentStatus::Pending->value,
                'payment_method' => $i % 3 === 0 ? 'bank_transfer' : 'cod',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'tax' => 0,
                'total' => round($subtotal - $discount + $shipping, 3),
                'currency' => 'JOD',
                'coupon_code' => $discount > 0 ? $coupon?->code : null,
                'shipping_address' => $address,
                'billing_address' => $address,
                'shipping_method' => 'Standard delivery',
                'tracking_number' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered], true) ? 'JO'.(100000 + $i) : null,
                'placed_at' => $placedAt,
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['variant']->product_id,
                    'product_variant_id' => $line['variant']->id,
                    'name' => $line['variant']->product->name,
                    'sku' => $line['variant']->sku,
                    'color' => $line['variant']->color?->name,
                    'size' => $line['variant']->size?->name,
                    'image' => $line['variant']->product->main_image,
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'total' => $line['total'],
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => OrderStatus::Pending->value,
                'note' => __('orders.placed'),
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);

            if ($status !== OrderStatus::Pending) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $status->value,
                    'note' => __('orders.status_changed', ['status' => $status->label()]),
                    'created_at' => $placedAt->copy()->addDay(),
                    'updated_at' => $placedAt->copy()->addDay(),
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $order->payment_method,
                'amount' => $order->total,
                'status' => $order->payment_status,
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);
        }

        StockMovement::create([
            'product_variant_id' => $variants->first()->id,
            'change' => 12,
            'reason' => 'restock',
            'note' => 'Seasonal intake from the workshop',
            'user_id' => User::where('email', 'manager@brada.test')->value('id'),
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);
    }
}
