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

        // Conteúdo alterado em anúncio ativo volta para rascunho.
        $contentFields = ['title', 'description', 'price_cents', 'condition'];
        $needsReview   = collect($contentFields)->contains(fn ($f) => array_key_exists($f, $data));

        if ($needsReview && $product->status === 'active') {
            $data['status'] = 'draft';
        }

        $product->update($data);

        // Substitui as imagens quando novos paths são enviados.
        if ($imagePaths !== null) {
            $existing = $product->images()->get()->keyBy('path');

            // Remove apenas as imagens retiradas da lista.
            $existing->each(function ($img) use ($imagePaths) {
                if (! in_array($img->path, $imagePaths)) {
                    $img->delete();
                }
            });

            // Atualiza a ordem das mantidas e cria registros para as novas.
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
