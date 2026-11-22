<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController
{
    public function index(Request $request, InventoryService $inventory)
    {
        $days = in_array((int) $request->input('days'), [7, 30, 90], true) ? (int) $request->input('days') : 30;

        $salesToday = Order::whereDate('created_at', today())
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->sum('total');

        $ordersToday = Order::whereDate('created_at', today())->count();

        $salesMonth = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->sum('total');

        $ordersMonth = Order::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $byStatus = Order::query()
            ->selectRaw('status, count(*) as order_count')
            ->groupBy('status')
            ->pluck('order_count', 'status');

        $revenue = Order::query()
            ->selectRaw('date(created_at) as day, sum(total) as revenue, count(*) as orders')
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $topProducts = OrderItem::query()
            ->selectRaw('product_id, name, sum(quantity) as sold, sum(total) as revenue')
            ->whereNotNull('product_id')
            ->groupBy('product_id', 'name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $checklist = [
            ['label' => __('setup.check_store'), 'done' => filled(setting('site.name')) && filled(setting('site.logo'))],
            ['label' => __('setup.check_colours'), 'done' => setting('theme.published_at') !== null],
            ['label' => __('setup.check_category'), 'done' => \App\Models\Category::exists()],
            ['label' => __('setup.check_product'), 'done' => Product::exists()],
            ['label' => __('setup.check_shipping'), 'done' => \App\Models\ShippingZone::exists()],
        ];

        return view('admin.dashboard', [
            'salesToday' => $salesToday,
            'ordersToday' => $ordersToday,
            'salesMonth' => $salesMonth,
            'ordersMonth' => $ordersMonth,
            'byStatus' => $byStatus,
            'lowStock' => $inventory->lowStock(),
            'topProducts' => $topProducts,
            'newCustomers' => User::customers()->where('created_at', '>=', now()->subDays(30))->count(),
            'recentOrders' => Order::latest()->limit(8)->get(),
            'pendingReviews' => Review::where('status', 'pending')->count(),
            'unreadMessages' => ContactMessage::where('status', 'unread')->count(),
            'revenue' => $revenue,
            'days' => $days,
            'checklist' => $checklist,
            'installed' => setting('site.installed', false),
        ]);
    }
}
