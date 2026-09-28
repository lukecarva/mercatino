<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o comprador: o vendedor enviou o pedido. */
class OrderShippedNotification extends Notification
{
    use Queueable;

    public function __construct(public SubOrder $subOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind'          => 'order_shipped',
            'message'       => "Seu pedido {$this->subOrder->order->code} foi enviado.",
            'url'           => "/conta/pedidos/{$this->subOrder->order->code}",
            'order_code'    => $this->subOrder->order->code,
            'tracking_code' => $this->subOrder->tracking_code,
        ];
    }
}
