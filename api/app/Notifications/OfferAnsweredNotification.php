<?php

namespace App\Notifications;

use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Para o comprador: o vendedor aceitou ou recusou a oferta. */
class OfferAnsweredNotification extends Notification
{
    use Queueable;

    public function __construct(public Offer $offer) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $accepted = $this->offer->status === 'accepted';
        $title    = $this->offer->product->title;

        return [
            'kind'       => 'offer_answered',
            'status'     => $this->offer->status,
            'message'    => $accepted
                ? "Sua oferta em \"{$title}\" foi aceita! Finalize a compra."
                : "Sua oferta em \"{$title}\" foi recusada.",
            'url'        => '/mensagens',
            'offer_id'   => $this->offer->id,
            'product_id' => $this->offer->product_id,
        ];
    }
}
