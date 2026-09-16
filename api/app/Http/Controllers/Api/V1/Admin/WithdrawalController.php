<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\WithdrawalResource;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WithdrawalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $withdrawals = Withdrawal::with('seller.user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return WithdrawalResource::collection($withdrawals);
    }

    public function process(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'provider_transfer_id' => ['required', 'string'],
        ]);

        $withdrawal = Withdrawal::where('status', 'pending')->findOrFail($id);

        $withdrawal->update([
            'status'               => 'completed',
            'provider_transfer_id' => $request->provider_transfer_id,
            'processed_at'         => now(),
        ]);

        return response()->json(['message' => 'Saque processado.']);
    }

    public function fail(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $withdrawal = Withdrawal::whereIn('status', ['pending', 'processing'])->findOrFail($id);

        $withdrawal->update([
            'status'         => 'failed',
            'failure_reason' => $request->reason,
            'processed_at'   => now(),
        ]);

        // Estorna crédito no ledger
        $balance = \App\Models\LedgerEntry::where('seller_id', $withdrawal->seller_id)->sum('amount_cents');
        \App\Models\LedgerEntry::create([
            'seller_id'           => $withdrawal->seller_id,
            'type'                => 'adjustment',
            'amount_cents'        => $withdrawal->amount_cents,
            'balance_after_cents' => $balance + $withdrawal->amount_cents,
            'description'         => "Estorno de saque #{$withdrawal->id} — {$request->reason}",
            'reference_type'      => Withdrawal::class,
            'reference_id'        => $withdrawal->id,
        ]);

        return response()->json(['message' => 'Saque marcado como falho e valor estornado.']);
    }
}
