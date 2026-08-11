<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Order\ConfirmReceipt;
use App\Actions\Payment\ApprovePayment;
use App\Http\Resources\OrderResource;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\SubOrder;
use App\Services\MercadoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $orders = Order::with(['subOrders.items', 'subOrders.seller', 'payment'])
            ->where('buyer_id', auth()->id())
            ->latest()
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(string $code): JsonResponse
    {
        $order = Order::with(['subOrders.items', 'subOrders.seller.user', 'payment'])
            ->where('buyer_id', auth()->id())
            ->where('code', $code)
            ->firstOrFail();

        return OrderResource::make($order)->response();
    }

    public function paymentStatus(string $code): JsonResponse
    {
        $order = Order::with('payment')
            ->where('buyer_id', auth()->id())
            ->where('code', $code)
            ->firstOrFail();

        return response()->json([
            'order_status'   => $order->status,
            'payment_status' => $order->payment?->status ?? 'pending',
            'pix_qr_code'    => $order->payment?->pix_qr_code,
            'pix_qr_base64'  => $order->payment?->pix_qr_base64,
            'pix_expiration' => $order->payment?->pix_expiration?->toISOString(),
        ]);
    }

    /**
     * Simula a aprovação do pagamento — disponível apenas no modo de
     * demonstração (sem gateway real), para destravar o fluxo de Pix/boleto
     * que, em produção, só avança via webhook do provedor.
     */
    public function simulatePayment(string $code, ApprovePayment $approvePayment): JsonResponse
    {
        abort_unless(MercadoPagoService::isFakeMode(), 403, 'Disponível apenas no modo de demonstração.');

        $order = Order::with('payment')
            ->where('buyer_id', auth()->id())
            ->where('code', $code)
            ->firstOrFail();

        abort_unless($order->payment, 404, 'Pagamento não encontrado para este pedido.');

        $approvePayment->execute($order->payment);

        return response()->json([
            'order_status'   => $order->fresh()->status,
            'payment_status' => $order->payment->fresh()->status,
        ]);
    }

    public function confirmReceipt(int $subOrderId, ConfirmReceipt $action): JsonResponse
    {
        $subOrder = SubOrder::whereHas('order', fn ($q) => $q->where('buyer_id', auth()->id()))
            ->findOrFail($subOrderId);

        $subOrder = $action->execute($subOrder);

        return response()->json(['message' => 'Recebimento confirmado. Pagamento liberado ao vendedor.']);
    }

    public function openDispute(Request $request, string $code): JsonResponse
    {
        $order = Order::where('buyer_id', auth()->id())->where('code', $code)->firstOrFail();

        $request->validate([
            'reason'      => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $dispute = Dispute::create([
            'order_id'    => $order->id,
            'buyer_id'    => auth()->id(),
            'seller_id'   => $order->subOrders->first()?->seller?->user_id,
            'reason'      => $request->reason,
            'description' => $request->description,
            'status'      => 'open',
        ]);

        return response()->json(['message' => 'Disputa aberta.', 'dispute_id' => $dispute->id], 201);
    }
}
