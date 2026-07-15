<?php

namespace App\Actions\Product;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListProducts
{
    public function execute(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['seller.user', 'category', 'brand', 'images' => fn ($q) => $q->orderBy('order')->limit(2)])
            ->active();

        if (!empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if (!empty($filters['category'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        }

        if (!empty($filters['brand'])) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $filters['brand']));
        }

        if (!empty($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        if (!empty($filters['size'])) {
            $query->where('size', $filters['size']);
        }

        if (!empty($filters['color'])) {
            $query->where('color', 'like', "%{$filters['color']}%");
        }

        if (!empty($filters['price_min'])) {
            $query->where('price_cents', '>=', $filters['price_min']);
        }

        if (!empty($filters['price_max'])) {
            $query->where('price_cents', '<=', $filters['price_max']);
        }

        if (!empty($filters['featured'])) {
            $query->where('is_boosted', true);
        }

        if (!empty($filters['seller_id'])) {
            $query->where('seller_id', $filters['seller_id']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc'  => $query->orderBy('price_cents'),
            'price_desc' => $query->orderByDesc('price_cents'),
            default      => $query->orderByDesc('is_boosted')->orderByDesc('created_at'),
        };

        return $query->paginate(15);
    }
}
