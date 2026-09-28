<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'sender_id'  => $this->sender_id,
            'sender'     => $this->whenLoaded('sender', fn () => [
                'id'   => $this->sender->id,
                'name' => $this->sender->name,
            ]),
            'body'       => $this->body,
            'type'       => $this->type,
            'read_at'    => $this->read_at?->toISOString(),
            'created_at' => $this->created_at->toISOString(),
            'is_mine'    => $this->sender_id === auth()->id(),
        ];
    }
}
