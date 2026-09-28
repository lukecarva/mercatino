<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'label'        => $this->label,
            // Canonical names
            'name'         => $this->name,
            'phone'        => $this->phone,
            'zip_code'     => $this->zip_code,
            'street'       => $this->street,
            'number'       => $this->number,
            'complement'   => $this->complement,
            'neighborhood' => $this->neighborhood,
            'city'         => $this->city,
            'state'        => $this->state,
            'country'      => $this->country,
            'is_default'   => $this->is_default,
            // Frontend aliases used by AddressForm / AddressesPage
            'recipient'    => $this->name,
            'zipcode'      => $this->zip_code,
            'district'     => $this->neighborhood,
        ];
    }
}
