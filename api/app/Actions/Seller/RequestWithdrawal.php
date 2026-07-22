<?php

namespace App\Actions\Seller;

use App\Models\LedgerEntry;
use App\Models\Plan;
use App\Models\SellerProfile;
use App\Models\Withdrawal;
use Illuminate\Validation\ValidationException;

class RequestWithdrawal
{
    public function execute(SellerProfile $seller, array $data): Withdrawal
    {
        $plan = $seller->plan;

        // Verifica valor mínimo do plano
        if ($plan && $data['amount_cents'] < $plan->withdrawal_min_cents) {
            throw ValidationException::withMessages([
                'amount_cents' => [
                    "O valor mínimo para saque no plano {$plan->name} é " .
                    'R$ ' . number_format($plan->withdrawal_min_cents / 100, 2, ',', '.') . '.',
                ],
            ]);
        }

        // Verifica saldo disponível
        $balance = (new GetSellerBalance)->execute($seller);

        if ($data['amount_cents'] > $balance['available_cents']) {
            throw ValidationException::withMessages([
                'amount_cents' => ['Saldo insuficiente para este saque.'],
            ]);
        }

        $withdrawal = Withdrawal::create([
            'seller_id'    => $seller->id,
            'amount_cents' => $data['amount_cents'],
            'pix_key'      => $data['pix_key'],
            'pix_key_type' => $data['pix_key_type'],
            'status'       => 'pending',
        ]);

        // Debita do ledger imediatamente (saldo fica reservado)
        $newBalance = $balance['available_cents'] - $data['amount_cents'];
        LedgerEntry::create([
            'seller_id'          => $seller->id,
            'type'               => 'withdrawal',
            'amount_cents'       => -$data['amount_cents'],
            'balance_after_cents'=> $newBalance,
            'description'        => "Saque #{$withdrawal->id} via PIX",
            'reference_type'     => Withdrawal::class,
            'reference_id'       => $withdrawal->id,
        ]);

        return $withdrawal;
    }
}
