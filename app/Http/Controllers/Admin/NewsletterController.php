<?php

namespace App\Http\Controllers\Admin;

use App\Models\NewsletterSubscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController
{
    public function index()
    {
        return view('admin.subscribers.index', [
            'subscribers' => NewsletterSubscriber::latest()->paginate(config('store.admin_per_page')),
            'total' => NewsletterSubscriber::count(),
        ]);
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['email', 'status', 'subscribed_at']);

            NewsletterSubscriber::chunk(500, function ($subscribers) use ($handle) {
                foreach ($subscribers as $subscriber) {
                    fputcsv($handle, [$subscriber->email, $subscriber->status, $subscriber->created_at?->toDateString()]);
                }
            });

            fclose($handle);
        }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', __('admin.subscriber_deleted'));
    }
}
