<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductModerationSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{seller: SellerProfile, category: Category} */
    private function sellerContext(): array
    {
        $seller   = SellerProfile::factory()->create(); // já atribui role 'seller'
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);
        Sanctum::actingAs($seller->user);

        return compact('seller', 'category');
    }

    private function validPayload(Category $category, string $status): array
    {
        return [
            'status'      => $status,
            'title'       => 'Bolsa de couro',
            'description' => 'Peça autêntica em ótimo estado.',
            'category_id' => $category->id,
            'condition'   => 'very_good',
            'price_cents' => 15000,
            'size'        => 'U',
            'color'       => 'Marrom',
        ];
    }

    public function test_seller_cannot_create_product_as_active(): void
    {
        ['category' => $category] = $this->sellerContext();

        $this->postJson('/api/v1/seller/products', $this->validPayload($category, 'active'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseMissing('products', ['status' => 'active']);
    }

    public function test_seller_can_submit_for_review_but_not_activate(): void
    {
        ['category' => $category] = $this->sellerContext();

        $this->postJson('/api/v1/seller/products', $this->validPayload($category, 'pending_review'))
            ->assertCreated();

        $this->assertDatabaseHas('products', ['status' => 'pending_review']);
        $this->assertDatabaseMissing('products', ['status' => 'active']);
    }

    public function test_seller_cannot_update_product_to_active(): void
    {
        ['seller' => $seller, 'category' => $category] = $this->sellerContext();

        $product = Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'status'      => 'draft',
        ]);

        $this->putJson("/api/v1/seller/products/{$product->id}", ['status' => 'active'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertSame('draft', $product->fresh()->status);
    }

    public function test_owner_sees_rejection_reason_on_own_product(): void
    {
        ['seller' => $seller, 'category' => $category] = $this->sellerContext();

        $product = Product::factory()->create([
            'seller_id'        => $seller->id,
            'category_id'      => $category->id,
            'brand_id'         => null,
            'status'           => 'rejected',
            'rejection_reason' => 'Fotos de baixa qualidade.',
        ]);

        $this->getJson("/api/v1/seller/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.rejection_reason', 'Fotos de baixa qualidade.');
    }
}
