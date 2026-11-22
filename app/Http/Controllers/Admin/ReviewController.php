<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController
{
    public function index(Request $request)
    {
        $query = Review::with('product')->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        return view('admin.reviews.index', [
            'reviews' => $query->paginate(config('store.admin_per_page'))->withQueryString(),
            'statuses' => ReviewStatus::options(),
        ]);
    }

    public function update(Request $request, Review $review)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(ReviewStatus::cases(), 'value'))],
            'reply' => ['nullable', 'string', 'max:1500'],
        ]);

        $review->update($data);

        return back()->with('success', __('admin.review_updated'));
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', __('admin.review_deleted'));
    }
}
