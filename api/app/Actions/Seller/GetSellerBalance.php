<?php

namespace App\Actions\Seller;

use App\Models\LedgerEntry;
use App\Models\SellerProfile;
use App\Models\Withdrawal;

class GetSellerBalance
{
    public function execute(SellerProfile $seller): array
    {
        $available = LedgerEntry::where('seller_id', $seller->id)
            ->sum('amount_cents');

        $pending = Withdrawal::where('seller_id', $seller->id)
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount_cents');

        return [
            'available_cents' => max(0, $available),
            'pending_cents'   => $pending,
            'total_cents'     => max(0, $available) + $pending,
        ];
    }
}
