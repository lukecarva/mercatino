<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Seller\GetSellerBalance;
use App\Http\Controllers\Api\V1\Controller;
use Illuminate\Http\JsonResponse;

class BalanceController extends Controller
{
    public function __invoke(GetSellerBalance $action): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        return response()->json($action->execute($seller));
    }
}
