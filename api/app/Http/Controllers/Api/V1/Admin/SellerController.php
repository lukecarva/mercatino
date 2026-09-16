<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\SellerProfileResource;
use App\Models\SellerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SellerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $sellers = SellerProfile::with(['user', 'plan'])
            ->when($request->q, fn ($q, $s) =>
                $q->where('store_name', 'like', "%{$s}%")
                  ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$s}%"))
            )
            ->when($request->identity_status, fn ($q, $s) => $q->where('identity_status', $s))
            ->latest()
            ->paginate(20);

        return SellerProfileResource::collection($sellers);
    }

    public function verifyIdentity(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:verified,rejected'],
        ]);

        $seller = SellerProfile::findOrFail($id);
        $seller->update([
            'identity_status'      => $request->status,
            'identity_verified_at' => $request->status === 'verified' ? now() : null,
        ]);

        return response()->json(['message' => "Identidade marcada como {$request->status}."]);
    }
}
