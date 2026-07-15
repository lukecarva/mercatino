<?php

namespace App\Actions\Product;

use App\Models\Product;
use App\Models\ProductImage;

class UpdateProduct
{
    public function execute(Product $product, array $data): Product
    {
        $imagePaths = $data['image_paths'] ?? null;
        unset($data['image_paths']);

        // If content changed while active, reset to draft for re-moderation
        $contentFields = ['title', 'description', 'price_cents', 'condition'];
        $needsReview   = collect($contentFields)->contains(fn ($f) => array_key_exists($f, $data));

        if ($needsReview && $product->status === 'active') {
            $data['status'] = 'draft';
        }

        $product->update($data);

        // Replace images if new paths provided
        if ($imagePaths !== null) {
            $existing = $product->images()->get()->keyBy('path');

            // Delete only images removed from the list (triggers file deletion via model event)
            $existing->each(function ($img) use ($imagePaths) {
                if (! in_array($img->path, $imagePaths)) {
                    $img->delete();
                }
            });

            // Update order for kept images; create records for new paths
            foreach ($imagePaths as $order => $path) {
                if ($existing->has($path)) {
                    $existing[$path]->update(['order' => $order]);
                } else {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'path'       => $path,
                        'order'      => $order,
                    ]);
                }
            }
        }

        return $product->load(['category', 'brand', 'images']);
    }
}
