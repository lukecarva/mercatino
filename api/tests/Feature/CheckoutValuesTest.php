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

class CheckoutValuesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{seller: SellerProfile, product: Product, buyer: User, address: Address} */
    private function scenario(int $price = 10000): array
    {
        $seller   = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Categoria', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);
        $product  = Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'price_cents' => $price,
            'status'      => 'active',
        ]);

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
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        return compact('seller', 'product', 'buyer', 'address');
    }

    public function test_shipping_price_comes_from_server_not_client(): void
    {
        ['seller' => $seller, 'buyer' => $buyer, 'address' => $address] = $this->scenario(10000);
        Sanctum::actingAs($buyer);

        // O cliente tenta forçar frete 0 via price_cents — deve ser ignorado;
        // o servidor resolve PAC = 1490 pelo id da opção.
        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [
                ['seller_id' => $seller->id, 'shipping_option_id' => 'pac', 'price_cents' => 0],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('orders', [
            'buyer_id'       => $buyer->id,
            'subtotal_cents' => 10000,
            'shipping_cents' => 1490,
            'total_cents'    => 11490,
        ]);
    }

    public function test_sedex_resolves_to_its_server_price(): void
    {
        ['seller' => $seller, 'buyer' => $buyer, 'address' => $address] = $this->scenario(10000);
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [
                ['seller_id' => $seller->id, 'shipping_option_id' => 'sedex'],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('orders', ['shipping_cents' => 2990, 'total_cents' => 12990]);
    }

    public function test_checkout_accepts_inline_address_and_persists_it(): void
    {
        ['seller' => $seller, 'buyer' => $buyer] = $this->scenario(10000);
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/checkout', [
            'address' => [
                'name'         => 'Maria Destinatária',
                'phone'        => '11988887777',
                'zip_code'     => '04500-000',
                'street'       => 'Av. Teste',
                'number'       => '99',
                'neighborhood' => 'Jardins',
                'city'         => 'São Paulo',
                'state'        => 'SP',
            ],
            'payment_method' => 'pix',
            'shipping'       => [
                ['seller_id' => $seller->id, 'shipping_option_id' => 'pac'],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('addresses', [
            'user_id'  => $buyer->id,
            'name'     => 'Maria Destinatária',
            'zip_code' => '04500-000',
        ]);
        $this->assertDatabaseHas('orders', ['buyer_id' => $buyer->id, 'shipping_cents' => 1490]);
    }

    public function test_checkout_requires_an_address(): void
    {
        ['seller' => $seller, 'buyer' => $buyer] = $this->scenario();
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/checkout', [
            'payment_method' => 'pix',
            'shipping'       => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertStatus(422);
    }

    public function test_unknown_shipping_option_is_rejected(): void
    {
        ['seller' => $seller, 'buyer' => $buyer, 'address' => $address] = $this->scenario();
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [
                ['seller_id' => $seller->id, 'shipping_option_id' => 'gratis'],
            ],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_shipping_for_a_seller_is_rejected(): void
    {
        ['buyer' => $buyer, 'address' => $address] = $this->scenario();
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [],
        ])->assertStatus(422);

        $this->assertDatabaseCount('orders', 0);
    }
}
