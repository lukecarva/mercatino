<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $price       = fake()->numberBetween(3900, 250000); // R$ 39 – R$ 2.500
        $hasDiscount = fake()->boolean(35);

        return [
            'seller_id'              => SellerProfile::factory(),
            // Produtos penduram em categorias-folha (com parent_id).
            'category_id'            => Category::query()->whereNotNull('parent_id')->inRandomOrder()->value('id'),
            'brand_id'               => Brand::query()->inRandomOrder()->value('id'),
            'title'                  => ucfirst(fake()->words(3, true)),
            'description'            => fake()->paragraphs(2, true),
            'condition'              => fake()->randomElement(['new', 'like_new', 'good', 'fair']),
            'price_cents'            => $price,
            'compare_at_price_cents' => $hasDiscount ? (int) round($price * fake()->randomFloat(2, 1.2, 1.9)) : null,
            'size'                   => fake()->randomElement(['PP', 'P', 'M', 'G', 'GG', '36', '38', '40', '42', 'Único']),
            'color'                  => fake()->randomElement(['Preto', 'Branco', 'Bege', 'Azul', 'Verde', 'Vermelho', 'Marrom', 'Cinza', 'Rosa']),
            'material'               => fake()->randomElement(['Algodão', 'Couro', 'Linho', 'Seda', 'Lã', 'Jeans', 'Poliéster', 'Viscose']),
            'accepts_offer'          => fake()->boolean(60),
            'status'                 => 'active',
            'is_boosted'             => false,
        ];
    }

    public function boosted(): static
    {
        return $this->state(fn () => [
            'is_boosted'    => true,
            'boosted_until' => now()->addDays(7),
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn () => ['status' => 'sold']);
    }
}
