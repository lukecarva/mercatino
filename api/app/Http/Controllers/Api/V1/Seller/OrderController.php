<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\SubOrderResource;
use App\Models\SubOrder;
use App\Notifications\OrderShippedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $subOrders = SubOrder::with(['order.buyer', 'items'])
            ->where('seller_id', $seller->id)
            ->latest()
            ->paginate(15);

        return SubOrderResource::collection($subOrders);
    }

    public function ship(Request $request, int $id): JsonResponse
    {
        $seller   = auth()->user()->sellerProfile;
        $subOrder = SubOrder::where('seller_id', $seller?->id)
            ->where('status', 'paid')
            ->findOrFail($id);

        $request->validate([
            'tracking_code' => ['required', 'string', 'max:100'],
            'tracking_url'  => ['nullable', 'url'],
        ]);

        $subOrder->update([
            'status'        => 'shipped',
            'tracking_code' => $request->tracking_code,
            'tracking_url'  => $request->tracking_url,
            'shipped_at'    => now(),
        ]);

        // Notifica o comprador que o pedido foi enviado.
        $subOrder->loadMissing('order.buyer');
        $subOrder->order->buyer?->notify(new OrderShippedNotification($subOrder));

        return response()->json(['message' => 'Pedido marcado como enviado.', 'sub_order' => new SubOrderResource($subOrder)]);
    }
}
