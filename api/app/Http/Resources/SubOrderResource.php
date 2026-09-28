<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'status'           => $this->status,
            'subtotal_cents'   => $this->subtotal_cents,
            'shipping_cents'   => $this->shipping_cents,
            'seller_net_cents' => $this->seller_net_cents,
            'tracking_code'    => $this->tracking_code,
            'tracking_url'     => $this->tracking_url,
            'shipped_at'       => $this->shipped_at?->toISOString(),
            'delivered_at'     => $this->delivered_at?->toISOString(),
            'completed_at'     => $this->completed_at?->toISOString(),
            'seller'           => new SellerProfileResource($this->whenLoaded('seller')),
            'items'            => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
