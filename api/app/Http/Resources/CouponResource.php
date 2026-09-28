<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'code'            => $this->code,
            'type'            => $this->type,
            'value'           => $this->value,
            'min_order_cents' => $this->min_order_cents,
            'max_uses'        => $this->max_uses,
            'uses_count'      => $this->uses_count,
            'expires_at'      => $this->expires_at?->toISOString(),
            'is_valid'        => $this->isValid(),
            'seller'          => new SellerProfileResource($this->whenLoaded('seller')),
        ];
    }
}
