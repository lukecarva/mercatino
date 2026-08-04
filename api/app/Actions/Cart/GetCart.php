<?php

namespace App\Actions\Cart;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Collection;

class GetCart
{
    public function execute(User $user): array
    {
        $items = CartItem::with([
            'product.seller.user',
            'product.images' => fn ($q) => $q->orderBy('order')->limit(1),
            'product.brand',
        ])
        ->where('user_id', $user->id)
        ->get();

        $grouped = $items
            ->filter(fn ($item) => $item->product && $item->product->status === 'active')
            ->groupBy(fn ($item) => $item->product->seller_id);

        $subtotalCents = $items->sum(fn ($i) => $i->product?->price_cents ?? 0);

        return [
            'items'           => $items,
            'grouped_by_seller' => $grouped,
            'subtotal_cents'  => $subtotalCents,
            'item_count'      => $items->count(),
        ];
    }
}
