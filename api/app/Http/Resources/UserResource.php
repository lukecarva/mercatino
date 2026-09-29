<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // PII (e-mail/telefone) só para o próprio usuário ou admin.
        $viewer    = $request->user();
        $canSeePii = $viewer !== null
            && ((int) $viewer->id === (int) $this->id || $viewer->hasRole('admin'));

        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'is_seller'       => $this->hasRole('seller'),
            'seller_profile'  => $this->whenLoaded('sellerProfile', fn () => [
                'slug'         => $this->sellerProfile?->slug,
                'store_name'   => $this->sellerProfile?->store_name,
                'plan_id'      => $this->sellerProfile?->plan_id,
                'verified'     => $this->sellerProfile?->identity_verified_at !== null,
            ]),
            'created_at'      => $this->created_at?->toISOString(),

            $this->mergeWhen($canSeePii, fn () => [
                'email'          => $this->email,
                'phone'          => $this->phone,
                'email_verified' => ! is_null($this->email_verified_at),
            ]),
        ];
    }
}
