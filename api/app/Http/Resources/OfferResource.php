<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'amount_cents' => $this->amount_cents,
            'status'       => $this->status,
            'message'      => $this->message,
            'expires_at'   => $this->expires_at->toISOString(),
            'created_at'   => $this->created_at->toISOString(),
            'product'      => new ProductResource($this->whenLoaded('product')),
            'buyer'        => new UserResource($this->whenLoaded('buyer')),
        ];
    }
}
