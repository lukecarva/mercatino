<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'product_id'  => $this->product_id,
            'title'       => $this->title,
            'price_cents' => $this->price_cents,
            'condition'   => $this->condition,
            'image_url'   => $this->image_url,
        ];
    }
}
