<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $seller  = auth()->user()->sellerProfile;
        abort_unless($seller, 404, 'Perfil de vendedor não encontrado.');

        $reviews = Review::with(['buyer', 'product'])
            ->where('seller_id', $seller->id)
            ->latest()
            ->paginate(15);

        return ReviewResource::collection($reviews);
    }
}
