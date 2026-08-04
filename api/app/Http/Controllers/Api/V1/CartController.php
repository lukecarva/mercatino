<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Cart\GetCart;
use App\Http\Resources\ProductResource;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(GetCart $action): JsonResponse
    {
        $cart    = $action->execute(auth()->user());
        $grouped = $cart['grouped_by_seller']->map(fn ($items) => [
            'seller'        => new \App\Http\Resources\SellerProfileResource($items->first()->product->seller),
            'items'         => ProductResource::collection($items->map->product),
            'subtotal_cents'=> $items->sum(fn ($i) => $i->product->price_cents),
        ])->values();

        return response()->json([
            'grouped_by_seller' => $grouped,
            'subtotal_cents'    => $cart['subtotal_cents'],
            'item_count'        => $cart['item_count'],
        ]);
    }

    public function addItem(Request $request): JsonResponse
    {
        $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);

        $product = Product::active()->findOrFail($request->product_id);

        // Não pode adicionar produto próprio
        if ($product->seller?->user_id === auth()->id()) {
            return response()->json(['message' => 'Você não pode comprar seu próprio produto.'], 422);
        }

        CartItem::firstOrCreate([
            'user_id'    => auth()->id(),
            'product_id' => $product->id,
        ]);

        return response()->json(['message' => 'Produto adicionado ao carrinho.']);
    }

    public function removeItem(int $productId): JsonResponse
    {
        CartItem::where('user_id', auth()->id())
            ->where('product_id', $productId)
            ->delete();

        return response()->json(['message' => 'Item removido do carrinho.']);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $request->validate(['code' => ['required', 'string']]);

        $coupon = Coupon::where('code', strtoupper($request->code))
            ->where('is_active', true)
            ->first();

        if (!$coupon || !$coupon->isValid()) {
            return response()->json(['message' => 'Cupom inválido ou expirado.'], 422);
        }

        return response()->json(new \App\Http\Resources\CouponResource($coupon->load('seller')));
    }

    public function removeCoupon(): JsonResponse
    {
        return response()->json(['message' => 'Cupom removido.']);
    }
}
