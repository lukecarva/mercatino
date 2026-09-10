<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CouponResource;
use App\Models\CouponUse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CouponController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $couponIds = CouponUse::where('user_id', auth()->id())->pluck('coupon_id');

        $coupons = \App\Models\Coupon::with('seller')
            ->whereIn('id', $couponIds)
            ->orWhereHas('seller', fn ($q) =>
                $q->whereHas('products', fn ($q) =>
                    $q->whereIn('id', auth()->user()->favorites()->pluck('product_id'))
                )
            )
            ->where('is_active', true)
            ->get();

        return CouponResource::collection($coupons);
    }
}
