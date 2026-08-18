<?php

namespace App\Console\Commands;

use App\Actions\Order\ConfirmReceipt;
use App\Models\Setting;
use App\Models\SubOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReleaseEscrow extends Command
{
    protected $signature = 'escrow:release';

    protected $description = 'Libera o escrow de sub-pedidos enviados cujo prazo expirou, exceto os com disputa ativa.';

    public function handle(ConfirmReceipt $confirmReceipt): int
    {
        $days      = (int) Setting::get('platform.payout_days', 7);
        $threshold = now()->subDays($days);

        // Elegíveis: enviados/entregues, cujo prazo venceu (conta a partir da entrega
        // quando registrada, senão do envio) e cujo pedido-mãe não tem disputa ativa.
        $subOrders = SubOrder::query()
            ->whereIn('status', ['shipped', 'delivered'])
            ->whereNotNull('shipped_at')
            ->where(function ($q) use ($threshold) {
                $q->where(fn ($q2) => $q2->whereNotNull('delivered_at')->where('delivered_at', '<=', $threshold))
                    ->orWhere(fn ($q2) => $q2->whereNull('delivered_at')->where('shipped_at', '<=', $threshold));
            })
            ->whereDoesntHave('order.disputes', fn ($q) => $q->whereIn('status', ['open', 'reviewing']))
            ->get();

        $released   = 0;
        $totalCents = 0;

        foreach ($subOrders as $subOrder) {
            // execute() retorna null quando não havia nada a liberar (corrida com
            // a confirmação manual); só contabilizamos liberações efetivas.
            $result = $confirmReceipt->execute($subOrder, auto: true);

            if ($result !== null) {
                $released++;
                $totalCents += (int) $result->seller_net_cents;
            }
        }

        $message = sprintf(
            'Escrow liberado: %d sub-pedido(s), total R$ %s (prazo: %d dias).',
            $released,
            number_format($totalCents / 100, 2, ',', '.'),
            $days,
        );

        $this->info($message);
        Log::info('escrow:release', [
            'released'    => $released,
            'total_cents' => $totalCents,
            'payout_days' => $days,
        ]);

        return self::SUCCESS;
    }
}
