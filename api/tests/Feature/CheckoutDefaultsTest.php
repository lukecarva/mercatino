<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckoutDefaultsTest extends TestCase
{
    use RefreshDatabase;

    private function product(SellerProfile $seller): Product
    {
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-'.Str::random(6), 'is_active' => true]);

        return Product::factory()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => null,
            'price_cents' => 10000,
            'status' => 'active',
        ]);
    }

    private function inlineAddress(string $number = '100'): array
    {
        return [
            'name' => 'Ana',
            'phone' => '11999999999',
            'zip_code' => '01000-000',
            'street' => 'Rua X',
            'number' => $number,
            'neighborhood' => 'Centro',
            'city' => 'São Paulo',
            'state' => 'SP',
        ];
    }

    private function checkout(SellerProfile $seller, array $address): void
    {
        $this->postJson('/api/v1/checkout', [
            'address' => $address,
            'payment_method' => 'pix',
            'shipping' => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertCreated();
    }

    public function test_commission_falls_back_to_plan_default_when_seller_has_no_plan(): void
    {
        $seller = SellerProfile::factory()->create(['plan_id' => null]);
        $product = $this->product($seller);
        $buyer = User::factory()->create();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        Sanctum::actingAs($buyer);
        $this->checkout($seller, $this->inlineAddress());

        // 18% (Plan::DEFAULT_COMMISSION_RATE) de 10000 = 1800; líquido = 8200.
        $this->assertDatabaseHas('sub_orders', [
            'seller_id' => $seller->id,
            'commission_cents' => 1800,
            'seller_net_cents' => 8200,
        ]);
    }

    public function test_inline_address_is_deduplicated_per_buyer(): void
    {
        $seller = SellerProfile::factory()->create(['plan_id' => null]);
        $p1 = $this->product($seller);
        $p2 = $this->product($seller);
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id]);
        $this->checkout($seller, $this->inlineAddress());

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id]);
        $this->checkout($seller, $this->inlineAddress()); // mesmo endereço

        $this->assertSame(1, Address::where('user_id', $buyer->id)->count());
    }

    public function test_distinct_inline_address_creates_a_new_row(): void
    {
        $seller = SellerProfile::factory()->create(['plan_id' => null]);
        $p1 = $this->product($seller);
        $p2 = $this->product($seller);
        $buyer = User::factory()->create();
        Sanctum::actingAs($buyer);

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $p1->id]);
        $this->checkout($seller, $this->inlineAddress('100'));

        CartItem::create(['user_id' => $buyer->id, 'product_id' => $p2->id]);
        $this->checkout($seller, $this->inlineAddress('200')); // número diferente

        $this->assertSame(2, Address::where('user_id', $buyer->id)->count());
    }
}
