<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Product\ToggleFavorite;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $products = Product::with(['seller.user', 'category', 'brand', 'images'])
            ->whereHas('favoritedBy', fn ($q) => $q->where('user_id', auth()->id()))
            ->active()
            ->latest()
            ->paginate(15);

        return ProductResource::collection($products);
    }

    public function store(int $productId, ToggleFavorite $action): JsonResponse
    {
        $product = Product::active()->findOrFail($productId);
        $action->add(auth()->user(), $product);

        return response()->json(['message' => 'Adicionado aos favoritos.']);
    }

    public function destroy(int $productId, ToggleFavorite $action): JsonResponse
    {
        $product = Product::findOrFail($productId);
        $action->remove(auth()->user(), $product);

        return response()->json(['message' => 'Removido dos favoritos.']);
    }
}
