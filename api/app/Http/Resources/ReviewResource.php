<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'rating'            => $this->rating,
            'comment'           => $this->comment,
            'seller_reply'      => $this->seller_reply,
            'seller_replied_at' => $this->seller_replied_at?->toISOString(),
            'created_at'        => $this->created_at->toISOString(),
            'buyer'             => new UserResource($this->whenLoaded('buyer')),
            'product'           => new ProductResource($this->whenLoaded('product')),
        ];
    }
}
