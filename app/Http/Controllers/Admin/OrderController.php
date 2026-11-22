<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request)
    {
        $query = Order::query()->withCount('items');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($payment = $request->input('payment_status')) {
            $query->where('payment_status', $payment);
        }

        if ($term = $request->input('q')) {
            $query->where(function ($q) use ($term) {
                $q->where('number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "%{$term}%")
                    ->orWhere('guest_email', 'like', "%{$term}%");
            });
        }

        $query->between($request->input('from'), $request->input('to'));

        $counts = Order::query()->selectRaw('status, count(*) as order_count')->groupBy('status')->pluck('order_count', 'status');

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(config('store.admin_per_page'))->withQueryString(),
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'counts' => $counts,
            'totals' => [
                'revenue' => (clone $query)->whereNotIn('status', ['cancelled', 'returned'])->sum('total'),
                'count' => (clone $query)->count(),
            ],
        ]);
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'histories.user', 'payments', 'user']),
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'nextSteps' => $order->statusEnum()->nextSteps(),
        ]);
    }

    public function status(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'note' => ['nullable', 'string', 'max:300'],
            'notify' => ['nullable', 'boolean'],
        ]);

        $this->orders->transition(
            $order,
            OrderStatus::from($data['status']),
            $data['note'] ?? null,
            $request->boolean('notify', true),
        );

        return back()->with('success', __('admin.order_status_updated'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payment_status' => ['nullable', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
        ]);

        $order->update(array_filter($data, fn ($value) => $value !== null));

        return back()->with('success', __('admin.order_updated'));
    }

    public function markPaid(Order $order)
    {
        $this->orders->markPaid($order);

        return back()->with('success', __('admin.order_paid'));
    }

    public function refund(Request $request, Order $order)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);

        $this->orders->refund($order, $data['note'] ?? null);

        return back()->with('success', __('admin.order_refunded'));
    }

    public function email(Order $order)
    {
        if (! $order->email) {
            return back()->with('warning', __('admin.order_no_email'));
        }

        try {
            Mail::to($order->email)->send(new OrderStatusMail($order));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('warning', __('admin.email_failed'));
        }

        return back()->with('success', __('admin.email_sent'));
    }

    public function invoice(Order $order)
    {
        $order->load('items');

        return Pdf::loadView('admin.orders.pdf.invoice', ['order' => $order])
            ->setPaper('a4')
            ->download('invoice-'.$order->number.'.pdf');
    }

    public function packingSlip(Order $order)
    {
        $order->load('items');

        return Pdf::loadView('admin.orders.pdf.packing-slip', ['order' => $order])
            ->setPaper('a4')
            ->download('packing-slip-'.$order->number.'.pdf');
    }
}
