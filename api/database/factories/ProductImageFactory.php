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
        // ProductImageResource serve URLs http diretamente, então usamos um
        // serviço de placeholder (sem precisar de storage real para a demo).
        return [
            'product_id' => Product::factory(),
            'path'       => 'https://picsum.photos/seed/' . fake()->unique()->slug() . '/800/1000',
            'order'      => 0,
        ];
    }
}
