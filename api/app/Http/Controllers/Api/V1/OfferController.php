<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\OfferResource;
use App\Models\Offer;
use App\Models\Product;
use App\Notifications\OfferAnsweredNotification;
use App\Notifications\OfferReceivedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function store(Request $request, int $productId): JsonResponse
    {
        $product = Product::active()->findOrFail($productId);

        $request->validate([
            'amount_cents' => [
                'required', 'integer',
                'min:' . (int) ($product->price_cents * 0.7), // mínimo 70%
            ],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        // Cancela oferta pendente anterior do mesmo comprador
        Offer::where('buyer_id', auth()->id())
            ->where('product_id', $productId)
            ->where('status', 'pending')
            ->update(['status' => 'canceled']);

        $offer = Offer::create([
            'buyer_id'     => auth()->id(),
            'product_id'   => $productId,
            'amount_cents' => $request->amount_cents,
            'message'      => $request->message,
            'status'       => 'pending',
            'expires_at'   => now()->addHours(48),
        ]);

        // Notifica o vendedor do anúncio.
        $product->loadMissing('seller.user');
        $offer->setRelation('product', $product);
        $product->seller?->user?->notify(new OfferReceivedNotification($offer));

        return OfferResource::make($offer->load(['product', 'buyer']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JsonResponse
    {
        $offer = Offer::with(['product.seller', 'buyer'])
            ->where(fn ($q) =>
                $q->where('buyer_id', auth()->id())
                  ->orWhereHas('product.seller', fn ($q) => $q->where('user_id', auth()->id()))
            )
            ->findOrFail($id);

        return OfferResource::make($offer)->response();
    }

    public function accept(int $id): JsonResponse
    {
        $offer = Offer::whereHas('product.seller', fn ($q) => $q->where('user_id', auth()->id()))
            ->where('status', 'pending')
            ->findOrFail($id);

        $offer->update(['status' => 'accepted']);

        $offer->loadMissing(['buyer', 'product']);
        $offer->buyer?->notify(new OfferAnsweredNotification($offer));

        return response()->json(['message' => 'Oferta aceita.', 'offer' => new OfferResource($offer)]);
    }

    public function decline(int $id): JsonResponse
    {
        $offer = Offer::whereHas('product.seller', fn ($q) => $q->where('user_id', auth()->id()))
            ->where('status', 'pending')
            ->findOrFail($id);

        $offer->update(['status' => 'declined']);

        $offer->loadMissing(['buyer', 'product']);
        $offer->buyer?->notify(new OfferAnsweredNotification($offer));

        return response()->json(['message' => 'Oferta recusada.']);
    }
}
