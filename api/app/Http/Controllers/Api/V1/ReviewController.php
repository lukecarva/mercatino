<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Models\SellerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    // Avaliações públicas de uma loja
    public function storeReviews(string $slug): AnonymousResourceCollection
    {
        $seller  = SellerProfile::where('slug', $slug)->firstOrFail();
        $reviews = Review::with(['buyer', 'product'])
            ->where('seller_id', $seller->id)
            ->latest()
            ->paginate(15);

        return ReviewResource::collection($reviews);
    }

    // Vendedor responde avaliação
    public function reply(Request $request, int $id): JsonResponse
    {
        $seller = auth()->user()->sellerProfile;
        abort_unless($seller, 403, 'Perfil de vendedor não encontrado.');

        $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        $review = Review::where('seller_id', $seller->id)
            ->whereNull('seller_reply')
            ->findOrFail($id);

        $review->update([
            'seller_reply'      => $request->reply,
            'seller_replied_at' => now(),
        ]);

        return ReviewResource::make($review)->response();
    }
}
