<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SellerInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'amount_cents'  => $this->amount_cents,
            'status'        => $this->status,
            'billing_cycle' => $this->billing_cycle,
            'invoice_url'   => $this->invoice_url,
            'due_at'        => $this->due_at->toISOString(),
            'paid_at'       => $this->paid_at?->toISOString(),
        ];
    }
}
