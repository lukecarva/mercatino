<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Product\ListProducts;
use App\Actions\Product\ShowProduct;
use App\Http\Requests\Product\ListProductsRequest;
use App\Http\Resources\ProductResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicProductController extends Controller
{
    public function index(ListProductsRequest $request, ListProducts $action): AnonymousResourceCollection
    {
        $products = $action->execute($request->validated());

        return ProductResource::collection($products);
    }

    public function show(string $slug, ShowProduct $action): JsonResponse
    {
        $product = $action->execute($slug);

        return ProductResource::make($product)->response();
    }
}
