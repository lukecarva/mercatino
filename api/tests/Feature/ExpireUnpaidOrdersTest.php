<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpireUnpaidOrdersTest extends TestCase
{
    use RefreshDatabase;

    /** Cria um pedido Pix pendente (produto marcado como vendido) e devolve o contexto. */
    private function pendingPixOrder(): array
    {
        $seller   = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);
        $product  = Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'price_cents' => 10000,
            'status'      => 'active',
        ]);

        $buyer   = User::factory()->create();
        $address = Address::create([
            'user_id' => $buyer->id, 'label' => 'Casa', 'name' => 'Ana',
            'phone' => '11999999999', 'zip_code' => '01000-000', 'street' => 'Rua X',
            'number' => '1', 'neighborhood' => 'Centro', 'city' => 'São Paulo',
            'state' => 'SP', 'country' => 'BR', 'is_default' => true,
        ]);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id]);

        Sanctum::actingAs($buyer);
        $this->postJson('/api/v1/checkout', [
            'address_id'     => $address->id,
            'payment_method' => 'pix',
            'shipping'       => [['seller_id' => $seller->id, 'shipping_option_id' => 'pac']],
        ])->assertCreated();

        $order = Order::where('buyer_id', $buyer->id)->firstOrFail();

        // Sanidade: checkout reserva o produto como vendido enquanto aguarda pagamento.
        $this->assertSame('sold', $product->fresh()->status);
        $this->assertSame('pending_payment', $order->status);

        return [$order, $product];
    }

    public function test_expired_pix_order_is_cancelled_and_product_returns_to_shelf(): void
    {
        [$order, $product] = $this->pendingPixOrder();

        $order->payment->update(['pix_expiration' => now()->subMinute()]);

        $this->artisan('orders:expire-unpaid')->assertExitCode(0);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('cancelled', $order->subOrders()->first()->status);
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame('active', $product->fresh()->status);
    }

    public function test_pix_order_within_expiration_window_is_untouched(): void
    {
        [$order, $product] = $this->pendingPixOrder();

        // pix_expiration ainda no futuro (mock define +30min).
        $this->artisan('orders:expire-unpaid')->assertExitCode(0);

        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertSame('sold', $product->fresh()->status);
    }
}
