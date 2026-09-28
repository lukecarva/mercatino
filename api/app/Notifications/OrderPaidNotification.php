<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o comprador: pagamento confirmado. */
class OrderPaidNotification extends Notification
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind'       => 'order_paid',
            'message'    => "Pagamento confirmado — pedido {$this->order->code}.",
            'url'        => "/conta/pedidos/{$this->order->code}",
            'order_code' => $this->order->code,
        ];
    }
}
