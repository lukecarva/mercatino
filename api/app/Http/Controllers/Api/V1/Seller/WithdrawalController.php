<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Seller\RequestWithdrawal;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Seller\RequestWithdrawalRequest;
use App\Http\Resources\WithdrawalResource;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WithdrawalController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $withdrawals = Withdrawal::where('seller_id', $seller->id)
            ->latest()
            ->paginate(15);

        return WithdrawalResource::collection($withdrawals);
    }

    public function store(RequestWithdrawalRequest $request, RequestWithdrawal $action): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $withdrawal = $action->execute($seller, $request->validated());

        return WithdrawalResource::make($withdrawal)
            ->response()
            ->setStatusCode(201);
    }
}
