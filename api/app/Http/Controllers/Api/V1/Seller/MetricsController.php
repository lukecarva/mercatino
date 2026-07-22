<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Seller\GetSellerMetrics;
use App\Http\Controllers\Api\V1\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetricsController extends Controller
{
    public function __invoke(Request $request, GetSellerMetrics $action): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $period = $request->query('period', '30d');

        return response()->json($action->execute($seller, $period));
    }
}
