<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test';

    private function pendingPayment(): Payment
    {
        $order = Order::create([
            'buyer_id'         => \App\Models\User::factory()->create()->id,
            'code'             => Order::generateCode(),
            'status'           => 'pending_payment',
            'payment_method'   => 'pix',
            'subtotal_cents'   => 10000,
            'shipping_cents'   => 0,
            'discount_cents'   => 0,
            'total_cents'      => 10000,
            'shipping_address' => ['city' => 'São Paulo'],
        ]);

        return Payment::create([
            'order_id'            => $order->id,
            'method'              => 'pix',
            'status'              => 'pending',
            'amount_cents'        => 10000,
            'provider_payment_id' => 'mp-' . $order->code,
        ]);
    }

    private function sign(string $dataId, string $ts = '1700000000', string $requestId = 'req-1'): array
    {
        $v1 = hash_hmac('sha256', "id:{$dataId};request-id:{$requestId};ts:{$ts};", self::SECRET);

        return [
            'x-signature'  => "ts={$ts},v1={$v1}",
            'x-request-id' => $requestId,
        ];
    }

    public function test_rejected_when_no_secret_is_configured(): void
    {
        config(['services.mercadopago.webhook_secret' => null]);
        $payment = $this->pendingPayment();

        $this->postJson('/api/v1/webhooks/mercadopago', [
            'type' => 'payment',
            'data' => ['id' => $payment->provider_payment_id, 'status' => 'approved'],
        ])->assertStatus(401);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_rejected_with_invalid_signature(): void
    {
        config(['services.mercadopago.webhook_secret' => self::SECRET]);
        $payment = $this->pendingPayment();

        $this->withHeaders([
            'x-signature'  => 'ts=1700000000,v1=deadbeef',
            'x-request-id' => 'req-1',
        ])->postJson('/api/v1/webhooks/mercadopago', [
            'type' => 'payment',
            'data' => ['id' => $payment->provider_payment_id, 'status' => 'approved'],
        ])->assertStatus(401);

        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_accepted_with_valid_signature(): void
    {
        config(['services.mercadopago.webhook_secret' => self::SECRET]);
        $payment = $this->pendingPayment();
        $dataId  = $payment->provider_payment_id;

        $this->withHeaders($this->sign($dataId))
            ->postJson('/api/v1/webhooks/mercadopago', [
                'type' => 'payment',
                'data' => ['id' => $dataId, 'status' => 'approved'],
            ])->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $payment->order->fresh()->status);
    }
}
