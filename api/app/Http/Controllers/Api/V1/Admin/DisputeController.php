<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Resources\DisputeResource;
use App\Models\Dispute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DisputeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $disputes = Dispute::with(['buyer', 'seller'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return DisputeResource::collection($disputes);
    }

    public function resolve(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'resolution'            => ['required', 'string', 'max:2000'],
            'resolved_in_favor_of'  => ['required', 'in:buyer,seller'],
        ]);

        $dispute = Dispute::whereIn('status', ['open', 'reviewing'])->findOrFail($id);

        $dispute->update([
            'status'               => 'resolved',
            'resolution'           => $request->resolution,
            'resolved_in_favor_of' => $request->resolved_in_favor_of,
        ]);

        return response()->json(['message' => 'Disputa resolvida.']);
    }
}
