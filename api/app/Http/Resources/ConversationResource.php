<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me    = auth()->id();
        $other = $this->buyer_id === $me ? $this->seller : $this->buyer;

        return [
            'id'              => $this->id,
            'is_buyer'        => $this->buyer_id === $me,
            'other_party'     => new UserResource($other),
            'product'         => new ProductResource($this->whenLoaded('product')),
            'last_message'    => $this->messages->first()?->body,
            'last_message_at' => $this->last_message_at?->toISOString(),
            'unread_count'    => $this->messages->where('sender_id', '!=', $me)->whereNull('read_at')->count(),
        ];
    }
}
