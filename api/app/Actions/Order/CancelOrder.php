<?php

namespace App\Actions\Order;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    /**
     * Cancela um pedido ainda não pago, devolve os produtos à vitrine e marca o
     * pagamento. Idempotente e seguro sob concorrência (lock no pedido).
     *
     * @return bool true se cancelou; false se o pedido já não era cancelável.
     */
    public function execute(Order $order, string $paymentStatus = 'failed'): bool
    {
        return DB::transaction(function () use ($order, $paymentStatus) {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->first();

            if ($locked === null || $locked->status !== 'pending_payment') {
                return false;
            }

            // Devolve à vitrine apenas os produtos ainda marcados como vendidos.
            $productIds = $locked->subOrders()
                ->with('items')
                ->get()
                ->flatMap->items
                ->pluck('product_id')
                ->unique();

            Product::whereIn('id', $productIds)
                ->where('status', 'sold')
                ->update(['status' => 'active']);

            $locked->subOrders()->update(['status' => 'cancelled']);
            $locked->update(['status' => 'cancelled']);
            $locked->payment?->update(['status' => $paymentStatus]);

            return true;
        });
    }
}
