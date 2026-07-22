<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use App\Models\Product;
use App\Models\ProductAuthenticityProof;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductAuthenticityProofController extends Controller
{
    public function store(Request $request, int $productId): JsonResponse
    {
        $request->validate([
            'type'   => ['required', 'in:invoice,serial_code,hang_tag,original_box,photo,other'],
            'notes'  => ['nullable', 'string', 'max:1000'],
            'image'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $seller  = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($productId);

        $path = null;
        if ($request->hasFile('image')) {
            // Disco privado: provas podem conter nota fiscal/dados pessoais.
            $path = $request->file('image')->store("product-proofs/{$product->id}", 'local');
        }

        $proof = ProductAuthenticityProof::create([
            'product_id' => $product->id,
            'type'       => $request->type,
            'notes'      => $request->notes,
            'path'       => $path,
        ]);

        return response()->json([
            'data' => [
                'id'    => $proof->id,
                'type'  => $proof->type,
                'notes' => $proof->notes,
                'url'   => $proof->url,
            ],
        ], 201);
    }

    public function destroy(int $productId, int $proofId): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        $product = Product::where('seller_id', $seller?->id)->findOrFail($productId);

        $proof = ProductAuthenticityProof::where('product_id', $product->id)->findOrFail($proofId);
        $proof->delete();

        return response()->json(['message' => 'Comprovante removido.']);
    }
}
