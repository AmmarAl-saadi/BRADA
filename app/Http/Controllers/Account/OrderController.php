<?php

namespace App\Http\Controllers\Account;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController
{
    public function index(Request $request)
    {
        return view('store.account.orders', [
            'orders' => $request->user()->orders()->with('items')->latest()->paginate(10),
            'meta' => ['title' => __('account.orders').' — '.setting('site.name')],
        ]);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return view('store.account.order', [
            'order' => $order->load(['items', 'histories', 'payments']),
            'meta' => ['title' => __('account.order', ['number' => $order->number])],
        ]);
    }

    public function reorder(Request $request, Order $order, OrderService $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $orders->reorder($order, $request->user());

        return redirect()->route('cart.index')->with('success', __('account.reordered'));
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->status === 'pending', 403);

        $orders->transition($order, \App\Enums\OrderStatus::Cancelled, __('account.cancelled_by_customer'));

        return back()->with('success', __('account.cancelled'));
    }
}
