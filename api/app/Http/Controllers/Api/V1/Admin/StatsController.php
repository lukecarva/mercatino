<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class StatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $stats = Cache::remember('admin:stats', 300, fn () => [
            'users' => [
                'total'      => User::count(),
                'new_today'  => User::whereDate('created_at', today())->count(),
                'sellers'    => SellerProfile::count(),
                'suspended'  => User::whereNotNull('suspended_at')->count(),
            ],
            'products' => [
                'total'          => Product::count(),
                'active'         => Product::where('status', 'active')->count(),
                'pending_review' => Product::where('status', 'pending_review')->count(),
                'rejected'       => Product::where('status', 'rejected')->count(),
            ],
            'orders' => [
                'total'       => Order::count(),
                'today'       => Order::whereDate('created_at', today())->count(),
                'paid'        => Order::whereIn('status', ['paid', 'completed'])->count(),
                'gmv_cents'   => Order::where('status', '!=', 'canceled')->sum('total_cents'),
            ],
            'withdrawals' => [
                'pending_count'  => Withdrawal::where('status', 'pending')->count(),
                'pending_cents'  => Withdrawal::where('status', 'pending')->sum('amount_cents'),
            ],
        ]);

        return response()->json($stats);
    }
}
