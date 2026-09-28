<?php

namespace App\Notifications;

use App\Models\SubOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o vendedor: escrow liberado (saldo disponível). */
class PayoutReleasedNotification extends Notification
{
    use Queueable;

    public function __construct(public SubOrder $subOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $value = number_format($this->subOrder->seller_net_cents / 100, 2, ',', '.');

        return [
            'kind'         => 'payout_released',
            'message'      => "Pagamento liberado — R$ {$value} disponível para saque (pedido {$this->subOrder->order->code}).",
            'url'          => '/vendedor/financeiro',
            'sub_order_id' => $this->subOrder->id,
        ];
    }
}
