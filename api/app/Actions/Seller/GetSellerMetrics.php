<?php

namespace App\Actions\Seller;

use App\Models\LedgerEntry;
use App\Models\Product;
use App\Models\SellerProfile;

class GetSellerMetrics
{
    public function execute(SellerProfile $seller, string $period = '30d'): array
    {
        $days  = (int) filter_var($period, FILTER_SANITIZE_NUMBER_INT) ?: 30;
        $since = now()->subDays($days);

        $products = Product::where('seller_id', $seller->id);

        $totalRevenueCents = LedgerEntry::where('seller_id', $seller->id)
            ->where('type', 'sale_credit')
            ->where('created_at', '>=', $since)
            ->sum('amount_cents');

        return [
            'period'               => $period,
            'active_listings'      => (clone $products)->where('status', 'active')->count(),
            'total_listings'       => (clone $products)->count(),
            'total_views'          => (clone $products)->sum('view_count'),
            'views_period'         => (clone $products)->where('updated_at', '>=', $since)->sum('view_count'),
            'revenue_cents'        => $totalRevenueCents,
            'total_favorites'      => \App\Models\Favorite::whereIn(
                'product_id',
                (clone $products)->pluck('id')
            )->count(),
        ];
    }
}
