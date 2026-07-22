<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Product\ListProducts;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SellerProfileResource;
use App\Models\SellerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicStoreController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $store = SellerProfile::with(['user', 'plan'])
            ->where('slug', $slug)
            ->firstOrFail();

        return SellerProfileResource::make($store)
            ->additional(['products_count' => $store->products()->active()->count()])
            ->response();
    }

    public function products(string $slug, ListProducts $action): AnonymousResourceCollection
    {
        $store = SellerProfile::where('slug', $slug)->firstOrFail();

        $products = $action->execute(['seller_id' => $store->id]);

        return ProductResource::collection($products);
    }
}
