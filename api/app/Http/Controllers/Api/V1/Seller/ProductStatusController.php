<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Product\UpdateProductStatus;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Product\UpdateProductStatusRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductStatusController extends Controller
{
    public function __invoke(UpdateProductStatusRequest $request, int $id, UpdateProductStatus $action): JsonResponse
    {
        $seller  = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($id);

        $product = $action->execute($product, $request->validated()['status']);

        return ProductResource::make($product)->response();
    }
}
