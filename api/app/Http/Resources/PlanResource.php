<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                        => $this->id,
            'name'                      => $this->name,
            'slug'                      => $this->slug,
            'price_month_cents'         => $this->price_month_cents,
            'price_year_cents'          => $this->price_year_cents,
            'commission_rate'           => $this->commission_rate,
            'max_active_listings'       => $this->max_active_listings,
            'included_boosts_per_cycle' => $this->included_boosts_per_cycle,
            'authentication_quota'      => $this->authentication_quota,
            'withdrawal_min_cents'      => $this->withdrawal_min_cents,
            'withdrawal_frequency'      => $this->withdrawal_frequency,
            'features'                  => $this->features,
            'position'                  => $this->position,
        ];
    }
}
