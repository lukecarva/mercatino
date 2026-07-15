<?php

namespace App\Actions\Product;

use App\Models\Product;

class ShowProduct
{
    public function execute(string $slug): Product
    {
        $product = Product::with([
            'seller.user',
            'category.parent',
            'brand',
            'images',
            'favoritedBy',
        ])
        ->active()
        ->where('slug', $slug)
        ->firstOrFail();

        $product->increment('view_count');

        return $product;
    }
}
