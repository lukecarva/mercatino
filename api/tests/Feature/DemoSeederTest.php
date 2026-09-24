<?php

namespace Tests\Feature;

use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\SubOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_a_navigable_marketplace(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(50, Product::count(), 'deve haver um catálogo razoável');
        $this->assertGreaterThan(0, SellerProfile::count());
        $this->assertGreaterThan(0, Order::where('status', 'completed')->count());
        $this->assertGreaterThan(0, Review::count());
        $this->assertGreaterThan(0, DB::table('favorites')->count());
        $this->assertGreaterThan(0, DB::table('notifications')->count(), 'contas de demo devem ter notificações');

        // Contas de demo fixas existem.
        $this->assertDatabaseHas('users', ['email' => 'vendedor@demo.test']);
        $this->assertDatabaseHas('users', ['email' => 'comprador@demo.test']);

        // Todo pedido concluído gera um crédito de escrow liberado no ledger.
        $completed = SubOrder::where('status', 'completed')->count();
        $this->assertSame($completed, LedgerEntry::where('type', 'sale_credit')->count());

        // Saldo do vendedor = soma dos créditos.
        $seller = SellerProfile::has('ledgerEntries')->first();
        $this->assertNotNull($seller);
        $this->assertGreaterThan(0, LedgerEntry::where('seller_id', $seller->id)->sum('amount_cents'));

        // Pelo menos um vendedor com reputação consolidada.
        $this->assertGreaterThan(0, SellerProfile::where('rating_count', '>', 0)->count());

        // Todo sub-pedido tem item (snapshot).
        $this->assertSame(SubOrder::count(), OrderItem::count());
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = Product::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, Product::count(), 'reseed não deve duplicar o catálogo');
    }
}
