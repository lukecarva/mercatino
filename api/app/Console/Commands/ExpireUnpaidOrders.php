<?php

namespace App\Console\Commands;

use App\Actions\Order\CancelOrder;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancela pedidos não pagos cujo Pix expirou e devolve os produtos à vitrine.';

    public function handle(CancelOrder $cancelOrder): int
    {
        $orders = Order::query()
            ->where('status', 'pending_payment')
            ->whereHas('payment', fn ($q) => $q
                ->whereNotNull('pix_expiration')
                ->where('pix_expiration', '<=', now()))
            ->get();

        $cancelled = 0;

        foreach ($orders as $order) {
            if ($cancelOrder->execute($order)) {
                $cancelled++;
            }
        }

        $this->info("Pedidos não pagos cancelados: {$cancelled}.");
        Log::info('orders:expire-unpaid', ['cancelled' => $cancelled]);

        return self::SUCCESS;
    }
}
