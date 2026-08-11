<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function quote(Request $request, ShippingService $shipping): JsonResponse
    {
        $request->validate([
            'zip_code'   => ['required', 'string', 'max:10'],
            'seller_ids' => ['required', 'array'],
        ]);

        return response()->json(['quotes' => $shipping->optionsFor($request->seller_ids)]);
    }
}
