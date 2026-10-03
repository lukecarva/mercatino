<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\MercadoPagoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderPaymentFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_failure_cancels_order_and_preserves_cart(): void
    {
        $seller = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-'.Str::random(6), 'is_active' => true]);
        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'brand_id' => null,
            'price_cents' => 10000,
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

        // Gateway indisponível: a chamada (fora da transação) lança exceção.
        $this->mock(MercadoPagoService::class, function ($m) {
            $m->shouldReceive('createPixPayment')->andThrow(new \RuntimeException('gateway down'));
        });

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'pix',
            'shipping' => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertStatus(500);

        // O pedido criado é cancelado, o produto volta à vitrine e o carrinho
        // é preservado (a limpeza só ocorre após o pagamento ser finalizado).
        $this->assertSame('active', $product->fresh()->status);
        $this->assertDatabaseHas('cart_items', ['user_id' => $buyer->id, 'product_id' => $product->id]);
        $this->assertDatabaseHas('orders', ['buyer_id' => $buyer->id, 'status' => 'cancelled']);
        $this->assertDatabaseMissing('orders', ['buyer_id' => $buyer->id, 'status' => 'paid']);
    }
}
