<?php

namespace App\Actions\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Notifications\NewSaleNotification;
use App\Notifications\OrderPaidNotification;
use Illuminate\Support\Facades\DB;

/**
 * Marca um pagamento como aprovado e move o pedido (e seus sub-pedidos)
 * para "pago". Fonte única usada pelo webhook do gateway e pela
 * simulação de pagamento no modo mock. Idempotente.
 */
class ApprovePayment
{
    public function execute(Payment $payment): Payment
    {
        $newlyApproved = DB::transaction(function () use (&$payment) {
            $payment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($payment->status === 'paid') {
                return false; // já aprovado — nada a fazer
            }

            $payment->update([
                'status'  => 'paid',
                'paid_at' => now(),
            ]);

            $order = $payment->order;
            $order->update(['status' => 'paid']);
            $order->subOrders()->update(['status' => 'paid']);

            return true;
        });

        if ($newlyApproved) {
            $this->notifyParticipants($payment->order);
        }

        return $payment;
    }

    private function notifyParticipants(Order $order): void
    {
        $order->load(['buyer', 'subOrders.seller.user']);

        $order->buyer?->notify(new OrderPaidNotification($order));

        foreach ($order->subOrders as $subOrder) {
            $subOrder->setRelation('order', $order);
            $subOrder->seller?->user?->notify(new NewSaleNotification($subOrder));
        }
    }
}
