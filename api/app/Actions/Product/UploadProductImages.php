<?php

namespace App\Actions\Product;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadProductImages
{
    public function execute(Product $product, array $images): Product
    {
        $nextOrder = $product->images()->max('order') ?? -1;

        foreach ($images as $file) {
            /** @var UploadedFile $file */
            $path = $file->store("products/{$product->id}", 'public');

            ProductImage::create([
                'product_id' => $product->id,
                'path'       => $path,
                'order'      => ++$nextOrder,
            ]);
        }

        return $product->load('images');
    }
}
