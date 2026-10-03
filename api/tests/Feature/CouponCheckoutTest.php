<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CouponCheckoutTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{seller: SellerProfile, buyer: User, address: Address} */
    private function scenario(int $price = 10000): array
    {
        $seller = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-'.Str::random(6), 'is_active' => true]);
        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => null,
            'price_cents' => $price,
            'status' => 'active',
        ]);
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
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        return compact('seller', 'buyer', 'address');
    }

    public function test_valid_coupon_applies_discount_and_increments_uses(): void
    {
        ['seller' => $seller, 'buyer' => $buyer, 'address' => $address] = $this->scenario(10000);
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
    }

    public function test_coupon_at_max_uses_is_rejected(): void
    {
        ['seller' => $seller, 'buyer' => $buyer, 'address' => $address] = $this->scenario();
        $coupon = Coupon::create([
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
