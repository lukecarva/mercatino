<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CouponCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function product(SellerProfile $seller, int $price): Product
    {
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-'.Str::random(6), 'is_active' => true]);

        return Product::factory()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => null,
            'price_cents' => $price,
            'status' => 'active',
        ]);
    }

    private function buyerWithAddress(): array
    {
        $buyer = User::factory()->create();
        $address = Address::create([
            'user_id' => $buyer->id,
            'label' => 'Casa',
            'name' => 'Ana',
            'phone' => '11999999999',
            'zip_code' => '01000-000',
            'street' => 'Rua X',
            'number' => '1',
            'neighborhood' => 'Centro',
            'city' => 'São Paulo',
            'state' => 'SP',
            'country' => 'BR',
            'is_default' => true,
        ]);

        return [$buyer, $address];
    }

    public function test_valid_coupon_is_funded_by_the_issuing_seller(): void
    {
        $seller = SellerProfile::factory()->create();
        $product = $this->product($seller, 10000);
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        $coupon = Coupon::create([
            'seller_id' => $seller->id,
            'code' => 'OFF10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_cents' => 0,
            'max_uses' => 5,
            'uses_count' => 0,
            'is_active' => true,
        ]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'pix',
            'coupon_code' => 'off10',
            'shipping' => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertCreated();

        // 10% de 10000 = 1000 de desconto; total = 10000 + 1490 (pac) - 1000.
        $this->assertDatabaseHas('orders', [
            'buyer_id' => $buyer->id,
            'discount_cents' => 1000,
            'total_cents' => 10490,
        ]);
        $this->assertSame(1, $coupon->fresh()->uses_count);
        $this->assertDatabaseHas('coupon_uses', ['coupon_id' => $coupon->id, 'user_id' => $buyer->id]);

        // O desconto sai do líquido do vendedor emissor, não da comissão.
        $sub = SubOrder::where('seller_id', $seller->id)->firstOrFail();
        $this->assertSame(
            $sub->subtotal_cents - $sub->commission_cents - 1000,
            $sub->seller_net_cents,
        );
    }

    public function test_coupon_discount_is_scoped_to_the_issuing_sellers_items(): void
    {
        $sellerA = SellerProfile::factory()->create();
        $sellerB = SellerProfile::factory()->create();
        $productA = $this->product($sellerA, 10000);
        $productB = $this->product($sellerB, 20000);
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $productA->id]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $productB->id]);

        // Cupom pertence ao vendedor A.
        Coupon::create([
            'seller_id' => $sellerA->id,
            'code' => 'A10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_cents' => 0,
            'max_uses' => 5,
            'uses_count' => 0,
            'is_active' => true,
        ]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'pix',
            'coupon_code' => 'A10',
            'shipping' => [
                ['seller_id' => $sellerA->id, 'shipping_option_id' => 'pac'],
                ['seller_id' => $sellerB->id, 'shipping_option_id' => 'pac'],
            ],
        ])->assertCreated();

        // Desconto = 10% só do subtotal de A (10000) = 1000.
        // total = 30000 (itens) + 2980 (2x pac) - 1000.
        $this->assertDatabaseHas('orders', [
            'buyer_id' => $buyer->id,
            'subtotal_cents' => 30000,
            'discount_cents' => 1000,
            'total_cents' => 31980,
        ]);

        // A financia o próprio cupom; B fica intacto.
        $subA = SubOrder::where('seller_id', $sellerA->id)->firstOrFail();
        $subB = SubOrder::where('seller_id', $sellerB->id)->firstOrFail();
        $this->assertSame($subA->subtotal_cents - $subA->commission_cents - 1000, $subA->seller_net_cents);
        $this->assertSame($subB->subtotal_cents - $subB->commission_cents, $subB->seller_net_cents);
    }

    public function test_coupon_from_a_seller_not_in_the_cart_is_rejected(): void
    {
        $sellerInCart = SellerProfile::factory()->create();
        $otherSeller = SellerProfile::factory()->create();
        $product = $this->product($sellerInCart, 10000);
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        // Cupom de um vendedor sem itens no carrinho.
        Coupon::create([
            'seller_id' => $otherSeller->id,
            'code' => 'ALHEIO',
            'type' => 'fixed',
            'value' => 500,
            'min_order_cents' => 0,
            'max_uses' => 5,
            'uses_count' => 0,
            'is_active' => true,
        ]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'pix',
            'coupon_code' => 'ALHEIO',
            'shipping' => [['seller_id' => $sellerInCart->id, 'shipping_option_id' => 'pac']],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_coupon_at_max_uses_is_rejected(): void
    {
        $seller = SellerProfile::factory()->create();
        $product = $this->product($seller, 10000);
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        Coupon::create([
            'seller_id' => $seller->id,
            'code' => 'MAXED',
            'type' => 'fixed',
            'value' => 500,
            'min_order_cents' => 0,
            'max_uses' => 1,
            'uses_count' => 1,
            'is_active' => true,
        ]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'pix',
            'coupon_code' => 'MAXED',
            'shipping' => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }
}
