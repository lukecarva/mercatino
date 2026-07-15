<?php

namespace App\Actions\Product;

use App\Models\Favorite;
use App\Models\Product;
use App\Models\User;

class ToggleFavorite
{
    public function add(User $user, Product $product): void
    {
        Favorite::firstOrCreate([
            'user_id'    => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function remove(User $user, Product $product): void
    {
        Favorite::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->delete();
    }
}
