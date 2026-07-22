<?php

namespace App\Actions\Seller;

use App\Models\Plan;
use App\Models\SellerProfile;
use App\Models\SellerSubscription;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class BecomeSeller
{
    public function execute(User $user, array $data): SellerProfile
    {
        if ($user->sellerProfile) {
            throw new HttpResponseException(
                response()->json(['message' => 'Você já possui um perfil de vendedor.'], 422)
            );
        }

        $freePlan = Plan::where('slug', 'vitrine')->firstOrFail();

        return DB::transaction(function () use ($user, $data, $freePlan): SellerProfile {
            $seller = SellerProfile::create([
                'user_id'                  => $user->id,
                'plan_id'                  => $freePlan->id,
                'store_name'               => $data['store_name'],
                'bio'                      => $data['bio'] ?? null,
                'document'                 => preg_replace('/\D/', '', $data['document']),
                'seller_terms_accepted_at' => now(),
            ]);

            // seller_subscriptions.seller_id FK references users.id (not seller_profiles.id)
            SellerSubscription::create([
                'seller_id'          => $user->id,
                'plan_id'            => $freePlan->id,
                'status'             => 'active',
                'billing_cycle'      => 'month',
                'started_at'         => now(),
                'current_period_end' => now()->addMonth(),
            ]);

            $user->assignRole('seller');

            return $seller->load('plan');
        });
    }
}
