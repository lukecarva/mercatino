<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancela pedidos não pagos cujo Pix expirou e devolve os produtos à vitrine.';

    public function handle(): int
    {
        $orders = Order::query()
            ->where('status', 'pending_payment')
            ->whereHas('payment', fn ($q) => $q
                ->whereNotNull('pix_expiration')
                ->where('pix_expiration', '<=', now()))
            ->with(['payment', 'subOrders.items'])
            ->get();

        $cancelled = 0;

        foreach ($orders as $order) {
            DB::transaction(function () use ($order, &$cancelled) {
                // Relê sob lock: evita corrida com a aprovação do pagamento.
                $locked = Order::whereKey($order->getKey())->lockForUpdate()->first();

                if ($locked === null || $locked->status !== 'pending_payment') {
                    return;
                }

                // Devolve à vitrine apenas os produtos ainda marcados como vendidos.
                $productIds = $order->subOrders
                    ->flatMap->items
                    ->pluck('product_id')
                    ->unique();

                Product::whereIn('id', $productIds)
                    ->where('status', 'sold')
                    ->update(['status' => 'active']);

                $locked->subOrders()->update(['status' => 'cancelled']);
                $locked->update(['status' => 'cancelled']);
                $order->payment?->update(['status' => 'failed']);

                $cancelled++;
            });
        }

        $this->info("Pedidos não pagos cancelados: {$cancelled}.");
        Log::info('orders:expire-unpaid', ['cancelled' => $cancelled]);

        return self::SUCCESS;
    }
}
