<?php

namespace App\Actions\Order;

use App\Models\LedgerEntry;
use App\Models\SubOrder;
use App\Notifications\PayoutReleasedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmReceipt
{
    /**
     * Confirma o recebimento de um sub-pedido e libera o escrow para o vendedor.
     *
     * @param  bool  $auto  Quando true, a confirmação é automática (scheduler de escrow):
     *                      não lança erro se o sub-pedido já não estiver elegível e
     *                      registra a liberação como automática no extrato.
     * @return SubOrder|null  O sub-pedido liberado, ou null quando (modo auto) não
     *                        havia nada a liberar — útil para o scheduler contabilizar.
     */
    public function execute(SubOrder $subOrder, bool $auto = false): ?SubOrder
    {
        return DB::transaction(function () use ($subOrder, $auto) {
            // Re-carrega com lock para evitar liberação dupla sob concorrência
            // (ex.: comprador confirma no mesmo instante em que o scheduler roda).
            $subOrder = SubOrder::whereKey($subOrder->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($subOrder->status, ['shipped', 'delivered'], true)) {
                if ($auto) {
                    return null; // já liberado/refundado ou ainda não enviado — nada a fazer
                }

                throw ValidationException::withMessages([
                    'status' => ['Só é possível confirmar recebimento de pedidos enviados.'],
                ]);
            }

            $subOrder->update([
                'status'       => 'completed',
                'completed_at' => now(),
            ]);

            // Libera verba para o vendedor (escrow release)
            $currentBalance = LedgerEntry::where('seller_id', $subOrder->seller_id)->sum('amount_cents');

            LedgerEntry::create([
                'seller_id'           => $subOrder->seller_id,
                'type'                => 'sale_credit',
                'amount_cents'        => $subOrder->seller_net_cents,
                'balance_after_cents' => $currentBalance + $subOrder->seller_net_cents,
                'description'         => $auto
                    ? "Venda liberada automaticamente — Sub-pedido #{$subOrder->id}"
                    : "Venda liberada — Sub-pedido #{$subOrder->id}",
                'reference_type'      => SubOrder::class,
                'reference_id'        => $subOrder->id,
            ]);

            // Conclui o pedido-mãe quando todos os sub-pedidos foram completados/reembolsados
            $order = $subOrder->order;
            $allDone = $order->subOrders()
                ->whereNotIn('status', ['completed', 'refunded'])
                ->doesntExist();

            if ($allDone) {
                $order->update(['status' => 'completed']);
            }

            // Notifica o vendedor que o saldo foi liberado.
            $subOrder->setRelation('order', $order);
            $subOrder->loadMissing('seller.user');
            $subOrder->seller?->user?->notify(new PayoutReleasedNotification($subOrder));

            return $subOrder;
        });
    }
}
