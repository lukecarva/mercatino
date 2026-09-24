<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\SellerProfile;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SimulatePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function pixOrder(User $buyer): Order
    {
        $seller = SellerProfile::factory()->create();

        $order = Order::create([
            'buyer_id'         => $buyer->id,
            'code'             => Order::generateCode(),
            'status'           => 'pending_payment',
            'payment_method'   => 'pix',
            'subtotal_cents'   => 20000,
            'shipping_cents'   => 2000,
            'discount_cents'   => 0,
            'total_cents'      => 22000,
            'shipping_address' => ['city' => 'São Paulo'],
        ]);

        SubOrder::create([
            'order_id'         => $order->id,
            'seller_id'        => $seller->id,
            'status'           => 'pending_payment',
            'subtotal_cents'   => 20000,
            'commission_cents' => 3600,
            'seller_net_cents' => 16400,
            'shipping_cents'   => 2000,
        ]);

        Payment::create([
            'order_id'            => $order->id,
            'method'              => 'pix',
            'status'              => 'pending',
            'amount_cents'        => 22000,
            'provider_payment_id' => 'fake-pix-' . $order->code,
        ]);

        return $order;
    }

    public function test_simulate_approves_a_pending_pix_order(): void
    {
        $buyer = User::factory()->create();
        $order = $this->pixOrder($buyer);

        Sanctum::actingAs($buyer);

        $this->postJson("/api/v1/orders/{$order->code}/simulate-payment")
            ->assertOk()
            ->assertJson(['order_status' => 'paid', 'payment_status' => 'paid']);

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment->fresh()->status);
        $this->assertNotNull($order->payment->fresh()->paid_at);
        $this->assertSame(0, $order->subOrders()->where('status', '!=', 'paid')->count());
    }

    public function test_simulate_is_idempotent(): void
    {
        $buyer = User::factory()->create();
        $order = $this->pixOrder($buyer);
        Sanctum::actingAs($buyer);

        $this->postJson("/api/v1/orders/{$order->code}/simulate-payment")->assertOk();
        $paidAt = $order->payment->fresh()->paid_at;

        $this->postJson("/api/v1/orders/{$order->code}/simulate-payment")->assertOk();

        $this->assertSame('paid', $order->payment->fresh()->status);
        $this->assertEquals($paidAt, $order->payment->fresh()->paid_at, 'não deve reaprovar');
    }

    public function test_simulate_is_forbidden_outside_demo_mode(): void
    {
        config(['services.mercadopago.access_token' => 'TEST-REAL-TOKEN']);

        $buyer = User::factory()->create();
        $order = $this->pixOrder($buyer);
        Sanctum::actingAs($buyer);

        $this->postJson("/api/v1/orders/{$order->code}/simulate-payment")->assertForbidden();

        $this->assertSame('pending', $order->payment->fresh()->status);
    }

    public function test_simulate_rejects_other_users_order(): void
    {
        $owner  = User::factory()->create();
        $order  = $this->pixOrder($owner);
        $other  = User::factory()->create();

        Sanctum::actingAs($other);

        $this->postJson("/api/v1/orders/{$order->code}/simulate-payment")->assertNotFound();
        $this->assertSame('pending', $order->payment->fresh()->status);
    }

    public function test_webhook_approves_payment(): void
    {
        config(['services.mercadopago.webhook_secret' => 'whsec_test']);

        $buyer  = User::factory()->create();
        $order  = $this->pixOrder($buyer);
        $dataId = $order->payment->provider_payment_id;

        $ts        = '1700000000';
        $requestId = 'req-test-1';
        $v1        = hash_hmac('sha256', "id:{$dataId};request-id:{$requestId};ts:{$ts};", 'whsec_test');

        $this->withHeaders([
            'x-signature'  => "ts={$ts},v1={$v1}",
            'x-request-id' => $requestId,
        ])->postJson('/api/v1/webhooks/mercadopago', [
            'type' => 'payment',
            'data' => ['id' => $dataId, 'status' => 'approved'],
        ])->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->payment->fresh()->status);
    }
}
