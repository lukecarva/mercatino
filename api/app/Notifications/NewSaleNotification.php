<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o vendedor: um dos seus itens foi vendido. */
class NewSaleNotification extends Notification
{
    use Queueable;

    public function __construct(public SubOrder $subOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $value = number_format($this->subOrder->subtotal_cents / 100, 2, ',', '.');

        return [
            'kind'          => 'new_sale',
            'message'       => "Nova venda — pedido {$this->subOrder->order->code} (R$ {$value}).",
            'url'           => '/vendedor/pedidos',
            'sub_order_id'  => $this->subOrder->id,
            'order_code'    => $this->subOrder->order->code,
        ];
    }
}
