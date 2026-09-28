<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'type'                => $this->type,
            'type_label'          => $this->typeLabel(),
            'amount_cents'        => $this->amount_cents,
            'balance_after_cents' => $this->balance_after_cents,
            'description'         => $this->description,
            'created_at'          => $this->created_at->toISOString(),
        ];
    }

    private function typeLabel(): string
    {
        return match ($this->type) {
            'sale_credit'       => 'Venda',
            'platform_fee'      => 'Taxa da plataforma',
            'boost_debit'       => 'Destaque',
            'withdrawal'        => 'Saque',
            'refund_debit'      => 'Reembolso',
            'subscription_debit'=> 'Assinatura',
            'adjustment'        => 'Ajuste',
            default             => $this->type,
        };
    }
}
