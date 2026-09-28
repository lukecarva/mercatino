<?php

namespace App\Notifications;

use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o vendedor: recebeu uma oferta em um anúncio. */
class OfferReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(public Offer $offer) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $value = number_format($this->offer->amount_cents / 100, 2, ',', '.');

        return [
            'kind'       => 'offer_received',
            'message'    => "Nova oferta de R$ {$value} em \"{$this->offer->product->title}\".",
            'url'        => '/mensagens',
            'offer_id'   => $this->offer->id,
            'product_id' => $this->offer->product_id,
        ];
    }
}
