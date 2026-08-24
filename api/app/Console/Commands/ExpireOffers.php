<?php

namespace App\Console\Commands;

use App\Models\Offer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireOffers extends Command
{
    protected $signature = 'offers:expire';

    protected $description = 'Marca como expiradas as ofertas pendentes cujo prazo (expires_at) venceu.';

    public function handle(): int
    {
        $count = Offer::query()
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $this->info("Ofertas expiradas: {$count}.");
        Log::info('offers:expire', ['expired' => $count]);

        return self::SUCCESS;
    }
}
