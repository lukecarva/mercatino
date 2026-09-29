<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    public function definition(): array
    {
        // Usa serviço de placeholder (sem storage real na demo).
        return [
            'product_id' => Product::factory(),
            'path'       => 'https://picsum.photos/seed/' . fake()->unique()->slug() . '/800/1000',
            'order'      => 0,
        ];
    }
}
