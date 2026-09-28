<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'order_id'              => $this->order_id,
            'reason'                => $this->reason,
            'description'           => $this->description,
            'status'                => $this->status,
            'resolution'            => $this->resolution,
            'resolved_in_favor_of'  => $this->resolved_in_favor_of,
            'created_at'            => $this->created_at->toISOString(),
            'buyer'                 => new UserResource($this->whenLoaded('buyer')),
            'seller'                => new UserResource($this->whenLoaded('seller')),
            'messages'              => MessageResource::collection($this->whenLoaded('messages')),
            'evidences'             => $this->whenLoaded('evidences', fn () =>
                $this->evidences->map(fn ($e) => [
                    'id'          => $e->id,
                    'url'         => $e->url,
                    'description' => $e->description,
                    'uploader_id' => $e->uploader_id,
                ])
            ),
        ];
    }
}
