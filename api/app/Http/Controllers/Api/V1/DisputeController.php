<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\DisputeResource;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\DisputeMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    public function show(int $id): JsonResponse
    {
        $dispute = Dispute::with(['buyer', 'seller', 'messages.sender', 'evidences'])
            ->where(fn ($q) =>
                $q->where('buyer_id', auth()->id())
                  ->orWhere('seller_id', auth()->id())
            )
            ->findOrFail($id);

        return DisputeResource::make($dispute)->response();
    }

    public function addMessage(Request $request, int $id): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $dispute = Dispute::where(fn ($q) =>
            $q->where('buyer_id', auth()->id())
              ->orWhere('seller_id', auth()->id())
        )->whereNotIn('status', ['resolved', 'closed'])->findOrFail($id);

        $message = DisputeMessage::create([
            'dispute_id' => $dispute->id,
            'sender_id'  => auth()->id(),
            'body'       => $request->body,
        ]);

        return response()->json(new \App\Http\Resources\MessageResource($message), 201);
    }

    public function addEvidence(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file'        => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $dispute = Dispute::where(fn ($q) =>
            $q->where('buyer_id', auth()->id())
              ->orWhere('seller_id', auth()->id())
        )->whereNotIn('status', ['resolved', 'closed'])->findOrFail($id);

        // Disco privado: evidências são sensíveis e restritas às partes/admin.
        $path = $request->file('file')->store("disputes/{$dispute->id}", 'local');

        $evidence = DisputeEvidence::create([
            'dispute_id'  => $dispute->id,
            'uploader_id' => auth()->id(),
            'path'        => $path,
            'description' => $request->description,
        ]);

        return response()->json([
            'id'          => $evidence->id,
            'url'         => $evidence->url,
            'description' => $evidence->description,
        ], 201);
    }
}
