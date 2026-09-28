<?php

namespace App\Http\Resources;

use App\Services\MercadoPagoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'code'             => $this->code,
            'status'           => $this->status,
            'payment_method'   => $this->payment_method,
            'payment_status'   => $this->payment?->status ?? 'pending',
            'demo_mode'        => MercadoPagoService::isFakeMode(),
            'subtotal_cents'   => $this->subtotal_cents,
            'shipping_cents'   => $this->shipping_cents,
            'discount_cents'   => $this->discount_cents,
            'total_cents'      => $this->total_cents,
            'shipping_address' => $this->shipping_address,
            'created_at'       => $this->created_at->toISOString(),
            'sub_orders'       => SubOrderResource::collection($this->whenLoaded('subOrders')),
            'payment'          => $this->whenLoaded('payment', fn () => [
                'status'         => $this->payment->status,
                'pix_qr_code'    => $this->payment->pix_qr_code,
                'pix_qr_base64'  => $this->payment->pix_qr_base64,
                'pix_expiration' => $this->payment->pix_expiration?->toISOString(),
                'boleto_url'     => $this->payment->boleto_url,
            ]),
        ];
    }
}
