<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $seller = $this->seller ?? auth()->user()->sellerProfile;

        return [
            'id'                      => $this->id,
            'status'                  => $this->status,
            'billing_cycle'           => $this->billing_cycle,
            'current_period_end'      => $this->current_period_end?->toISOString(),
            'trial_ends_at'           => $this->trial_ends_at?->toISOString(),
            'canceled_at'             => $this->canceled_at?->toISOString(),
            'plan'                    => new PlanResource($this->whenLoaded('plan')),
            'active_listings_count'   => $seller?->products()->whereIn('status', ['active', 'draft'])->count() ?? 0,
            'boost_credits_left'      => $this->boostCreditsLeft($seller),
        ];
    }

    private function boostCreditsLeft($seller): int
    {
        if (!$seller) {
            return 0;
        }

        $period = now()->format('Y-m');
        $boost  = \App\Models\BoostCredit::where('seller_id', $seller->id)
            ->where('period', $period)
            ->first();

        if (!$boost) {
            return $this->plan->included_boosts_per_cycle ?? 0;
        }

        return max(0, $boost->total - $boost->used);
    }
}
