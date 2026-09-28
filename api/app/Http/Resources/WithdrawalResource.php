<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'amount_cents' => $this->amount_cents,
            'status'       => $this->status,
            'pix_key'      => $this->pix_key,
            'pix_key_type' => $this->pix_key_type,
            'processed_at' => $this->processed_at?->toISOString(),
            'created_at'   => $this->created_at->toISOString(),
        ];
    }
}
