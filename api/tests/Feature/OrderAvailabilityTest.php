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

class OrderAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function buyerWithAddress(): array
    {
        $buyer   = User::factory()->create();
        $address = Address::create([
            'user_id'      => $buyer->id,
            'label'        => 'Casa',
            'name'         => 'Ana Teste',
            'phone'        => '11999999999',
            'zip_code'     => '01000-000',
            'street'       => 'Rua X',
            'number'       => '1',
            'neighborhood' => 'Centro',
            'city'         => 'São Paulo',
            'state'        => 'SP',
            'country'      => 'BR',
            'is_default'   => true,
        ]);

        return [$buyer, $address];
    }

    private function product(SellerProfile $seller, string $status = 'active'): Product
    {
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);

        return Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'price_cents' => 10000,
            'status'      => $status,
        ]);
    }

    public function test_checkout_is_rejected_when_the_only_item_became_unavailable(): void
    {
        $seller  = SellerProfile::factory()->create();
        $product = $this->product($seller);
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        // Simula uma venda concorrente que já marcou o produto como vendido.
        $product->update(['status' => 'sold']);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_skips_unavailable_item_and_keeps_the_available_one(): void
    {
        $seller    = SellerProfile::factory()->create();
        $available  = $this->product($seller);
        $soldAlready = $this->product($seller, 'sold');
        [$buyer, $address] = $this->buyerWithAddress();
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $available->id]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $soldAlready->id]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertCreated();

        // Só o item disponível entra no pedido; o já vendido não é duplicado.
        $this->assertDatabaseHas('orders', ['buyer_id' => $buyer->id, 'subtotal_cents' => 10000]);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['product_id' => $available->id]);
        $this->assertSame('sold', $available->fresh()->status);
    }
}
