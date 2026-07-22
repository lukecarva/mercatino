<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Product\UploadProductImages;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Product\UploadProductImagesRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductImageController extends Controller
{
    public function __invoke(UploadProductImagesRequest $request, int $productId, UploadProductImages $action): JsonResponse
    {
        $seller  = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($productId);

        $product = $action->execute($product, $request->file('images'));

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(201);
    }
}
