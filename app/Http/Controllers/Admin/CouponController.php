<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Requests\CouponRequest;
use App\Models\Coupon;

class CouponController
{
    public function index()
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::withCount('orders')->latest()->paginate(config('store.admin_per_page')),
            'types' => CouponType::options(),
        ]);
    }

    public function store(CouponRequest $request)
    {
        Coupon::create($request->validated());

        return back()->with('success', __('admin.coupon_created'));
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        $coupon->update($request->validated());

        return back()->with('success', __('admin.coupon_updated'));
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', __('admin.coupon_deleted'));
    }
}
