<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController
{
    public function index(Request $request)
    {
        $query = User::customers()->withCount('orders')->withSum('orders', 'total');

        if ($term = $request->input('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        if ($request->boolean('blocked')) {
            $query->where('is_blocked', true);
        }

        if ($tag = $request->input('tag')) {
            $query->whereJsonContains('tags', $tag);
        }

        return view('admin.customers.index', [
            'customers' => $query->latest()->paginate(config('store.admin_per_page'))->withQueryString(),
            'tags' => User::customers()->pluck('tags')->flatten()->filter()->unique()->values(),
        ]);
    }

    public function show(User $customer)
    {
        abort_unless($customer->isCustomer(), 404);

        return view('admin.customers.show', [
            'customer' => $customer->load(['addresses', 'orders' => fn ($q) => $q->latest()]),
            'lifetime' => $customer->lifetimeValue(),
            'orderCount' => $customer->orders()->count(),
            'average' => (float) $customer->orders()->avg('total'),
        ]);
    }

    public function update(Request $request, User $customer)
    {
        abort_unless($customer->isCustomer(), 404);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'string', 'max:300'],
        ]);

        $customer->update([
            'notes' => $data['notes'] ?? null,
            'tags' => collect(explode(',', (string) ($data['tags'] ?? '')))
                ->map(fn ($t) => trim($t))->filter()->unique()->values()->all(),
        ]);

        return back()->with('success', __('admin.customer_updated'));
    }

    public function toggleBlock(User $customer)
    {
        abort_unless($customer->isCustomer(), 404);

        $customer->update(['is_blocked' => ! $customer->is_blocked]);

        return back()->with('success', $customer->is_blocked
            ? __('admin.customer_blocked')
            : __('admin.customer_unblocked'));
    }

    public function export(): StreamedResponse
    {
        $filename = 'customers-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['name', 'email', 'phone', 'orders', 'lifetime_value', 'blocked', 'joined']);

            User::customers()->withCount('orders')->withSum('orders', 'total')->chunk(200, function ($customers) use ($handle) {
                foreach ($customers as $customer) {
                    fputcsv($handle, [
                        $customer->name,
                        $customer->email,
                        $customer->phone,
                        $customer->orders_count,
                        $customer->orders_sum_total,
                        $customer->is_blocked ? 'yes' : 'no',
                        $customer->created_at?->toDateString(),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
