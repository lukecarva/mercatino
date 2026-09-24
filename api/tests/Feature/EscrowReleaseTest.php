<?php

namespace Tests\Feature;

use App\Models\Dispute;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\Setting;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EscrowReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('platform.payout_days', 7);
    }

    /** Cria um sub-pedido enviado há N dias, retornando [subOrder, order]. */
    private function shippedSubOrder(int $shippedDaysAgo, int $net = 42000): array
    {
        $buyer  = User::factory()->create();
        $seller = SellerProfile::create([
            'user_id'    => User::factory()->create()->id,
            'store_name' => 'Loja Teste',
            'slug'       => 'loja-' . Str::random(8),
        ]);

        $order = Order::create([
            'buyer_id'         => $buyer->id,
            'code'             => Order::generateCode(),
            'status'           => 'paid',
            'payment_method'   => 'pix',
            'subtotal_cents'   => $net,
            'total_cents'      => $net,
            'shipping_address' => ['city' => 'São Paulo'],
        ]);

        $subOrder = SubOrder::create([
            'order_id'         => $order->id,
            'seller_id'        => $seller->id,
            'status'           => 'shipped',
            'subtotal_cents'   => $net,
            'commission_cents' => 0,
            'seller_net_cents' => $net,
            'shipped_at'       => now()->subDays($shippedDaysAgo),
        ]);

        return [$subOrder, $order];
    }

    public function test_releases_escrow_after_window(): void
    {
        [$subOrder, $order] = $this->shippedSubOrder(shippedDaysAgo: 8, net: 42000);

        $this->artisan('escrow:release')->assertSuccessful();

        $subOrder->refresh();
        $this->assertSame('completed', $subOrder->status);
        $this->assertNotNull($subOrder->completed_at);

        $this->assertSame('completed', $order->refresh()->status);

        $this->assertSame(
            42000,
            (int) LedgerEntry::where('seller_id', $subOrder->seller_id)->sum('amount_cents'),
        );
    }

    public function test_does_not_release_within_window(): void
    {
        [$subOrder] = $this->shippedSubOrder(shippedDaysAgo: 2);

        $this->artisan('escrow:release')->assertSuccessful();

        $this->assertSame('shipped', $subOrder->refresh()->status);
        $this->assertSame(0, LedgerEntry::count());
    }

    public function test_does_not_release_when_dispute_is_active(): void
    {
        [$subOrder, $order] = $this->shippedSubOrder(shippedDaysAgo: 10);

        Dispute::create([
            'order_id'    => $order->id,
            'buyer_id'    => $order->buyer_id,
            'seller_id'   => User::factory()->create()->id,
            'reason'      => 'Produto não recebido',
            'description' => 'Ainda não chegou.',
            'status'      => 'open',
        ]);

        $this->artisan('escrow:release')->assertSuccessful();

        $this->assertSame('shipped', $subOrder->refresh()->status);
        $this->assertSame(0, LedgerEntry::count());
    }

    public function test_release_is_idempotent(): void
    {
        [$subOrder] = $this->shippedSubOrder(shippedDaysAgo: 10, net: 30000);

        $this->artisan('escrow:release')->assertSuccessful();
        $this->artisan('escrow:release')->assertSuccessful();

        $this->assertSame(1, LedgerEntry::where('seller_id', $subOrder->seller_id)->count());
        $this->assertSame(
            30000,
            (int) LedgerEntry::where('seller_id', $subOrder->seller_id)->sum('amount_cents'),
        );
    }
}
