<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductModerationController extends Controller
{
    public function pending(): AnonymousResourceCollection
    {
        $products = Product::with(['seller.user', 'category', 'brand', 'images'])
            ->where('status', 'pending_review')
            ->oldest()
            ->paginate(20);

        return ProductResource::collection($products);
    }

    public function approve(int $id): JsonResponse
    {
        $product = Product::where('status', 'pending_review')->findOrFail($id);
        $product->update(['status' => 'active', 'rejection_reason' => null]);

        return response()->json(['message' => 'Anúncio aprovado.']);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $product = Product::where('status', 'pending_review')->findOrFail($id);
        $product->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->reason,
        ]);

        return response()->json(['message' => 'Anúncio rejeitado.']);
    }
}
