<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Actions\Product\CreateProduct;
use App\Actions\Product\UpdateProduct;
use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Product\CreateProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $seller = auth()->user()->sellerProfile;

        abort_unless($seller, 403, 'Perfil de vendedor não encontrado.');

        $status = request('status');

        $products = Product::with(['category', 'brand', 'images'])
            ->where('seller_id', $seller->id)
            ->withTrashed()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15);

        return ProductResource::collection($products);
    }

    public function show(int $id): JsonResponse
    {
        $seller  = auth()->user()->sellerProfile;

        abort_unless($seller, 403, 'Perfil de vendedor não encontrado.');

        $product = Product::with(['category', 'brand', 'images'])
            ->where('seller_id', $seller->id)
            ->withTrashed()
            ->findOrFail($id);

        return ProductResource::make($product)->response();
    }

    public function store(CreateProductRequest $request, CreateProduct $action): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;

        abort_unless($seller, 403, 'Perfil de vendedor não encontrado.');

        $product = $action->execute($seller, $request->validated());

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateProductRequest $request, int $id, UpdateProduct $action): JsonResponse
    {
        $seller  = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($id);

        $product = $action->execute($product, $request->validated());

        return ProductResource::make($product)->response();
    }

    public function destroy(int $id): JsonResponse
    {
        $seller  = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($id);

        abort_if(
            in_array($product->status, ['active', 'sold']),
            422,
            'Não é possível excluir um anúncio ativo ou vendido.'
        );

        $product->delete();

        return response()->json(['message' => 'Anúncio excluído.']);
    }
}
