<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SellerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'user_id'        => $this->user_id,
            'slug'           => $this->slug,
            'store_name'     => $this->store_name,
            'bio'            => $this->bio,
            'logo'           => $this->logo ? asset('storage/' . $this->logo) : null,
            'banner'         => $this->banner ? asset('storage/' . $this->banner) : null,
            'rating_avg'     => $this->rating_avg,
            'rating_count'   => $this->rating_count,
            'identity_status'=> $this->identity_status,
            'user'           => new UserResource($this->whenLoaded('user')),
        ];
    }
}
