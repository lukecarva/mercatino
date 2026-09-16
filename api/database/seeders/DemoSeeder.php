<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\NewSaleNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderShippedNotification;
use App\Notifications\PayoutReleasedNotification;
use Illuminate\Database\Seeder;

/**
 * Popula um marketplace navegável para demonstração/portfólio:
 * vendedores com lojas, anúncios com imagens, favoritos, pedidos
 * (concluídos e em andamento) alimentando o ledger/escrow, e avaliações.
 *
 * Depende de PlansSeeder, CategoriesSeeder, BrandsSeeder e
 * RolesAndPermissionsSeeder (chamados antes no DatabaseSeeder).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            $this->command?->warn('DemoSeeder: já há produtos — pulando para não duplicar.');

            return;
        }

        $leafCategories = Category::query()->whereNotNull('parent_id')->get();
        $brands         = Brand::query()->get();

        if ($leafCategories->isEmpty() || $brands->isEmpty()) {
            $this->command?->error('DemoSeeder: rode os seeders de catálogo antes (categorias/marcas).');

            return;
        }

        $storeNames = [
            'Brechó Camélia', 'Garimpo da Rua Augusta', 'Ateliê Reuse',
            'Vintage & Cia', 'Segunda Dança', 'Closet Compartilhado',
        ];

        $sellers = collect();

        foreach ($storeNames as $i => $storeName) {
            // Primeiro vendedor com credenciais fixas (documentadas no README).
            $user = User::factory()->create($i === 0 ? [
                'name'  => 'Vendedor Demo',
                'email' => 'vendedor@demo.test',
            ] : []);
            $user->assignRole('seller');

            $plan = $i === 0 ? 'atelier' : fake()->randomElement(['vitrine', 'pro', 'atelier']);

            $seller = SellerProfile::factory()->plan($plan)->create([
                'user_id'    => $user->id,
                'store_name' => $storeName,
            ]);

            $this->seedProductsFor($seller, $leafCategories, $brands);

            $sellers->push($seller);
        }

        // Compradores (um com credenciais fixas).
        $buyers = collect();
        foreach (range(1, 10) as $i) {
            $buyer = User::factory()->create($i === 1 ? [
                'name'  => 'Comprador Demo',
                'email' => 'comprador@demo.test',
            ] : []);
            $buyer->assignRole('buyer');
            $buyers->push($buyer);
        }

        $this->seedFavorites($buyers, Product::query()->where('status', 'active')->get());
        $demoSub = $this->seedOrders($sellers, $buyers);
        $this->fixLedgerBalances();
        $this->refreshSellerRatings($sellers);
        $this->seedDemoNotifications($demoSub);

        $this->command?->info(sprintf(
            'DemoSeeder: %d vendedores, %d produtos, %d pedidos, %d avaliações.',
            $sellers->count(),
            Product::count(),
            Order::count(),
            Review::count(),
        ));
    }

    private function seedProductsFor(SellerProfile $seller, $leafCategories, $brands): void
    {
        $count = fake()->numberBetween(9, 16);

        foreach (range(1, $count) as $n) {
            $category = $leafCategories->random();
            $brand    = $brands->random();
            $boosted  = fake()->boolean(12);

            $title = trim(sprintf(
                '%s %s %s',
                $brand->name,
                \Illuminate\Support\Str::singular($category->name),
                fake()->randomElement(['Vintage', 'Clássico', 'Premium', 'Slim', 'Oversized', '']),
            ));

            $factory = Product::factory()->for($seller, 'seller');
            if ($boosted) {
                $factory = $factory->boosted();
            }

            $product = $factory->create([
                'category_id' => $category->id,
                'brand_id'    => $brand->id,
                'title'       => $title,
            ]);

            // 3 imagens por produto, estáveis por slug.
            foreach (range(0, 2) as $order) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'path'       => "https://picsum.photos/seed/{$product->slug}-{$order}/800/1000",
                    'order'      => $order,
                ]);
            }
        }
    }

    private function seedFavorites($buyers, $products): void
    {
        if ($products->isEmpty()) {
            return;
        }

        foreach ($buyers as $buyer) {
            $picks = $products->random(min(fake()->numberBetween(3, 8), $products->count()));
            foreach ($picks as $product) {
                $product->favoritedBy()->syncWithoutDetaching($buyer->id);
            }
        }
    }

    private function seedOrders($sellers, $buyers): ?SubOrder
    {
        $balances = [];

        // Pedido garantido entre as contas de demo (showcase + notificações).
        $demoSub = $this->makeOrder($sellers->first(), $buyers->first(), 'completed', $balances);

        // 17 pedidos concluídos (alimentam ledger/metrics) + 6 em andamento.
        $this->makeOrders($sellers, $buyers, count: 17, state: 'completed', balances: $balances);
        $this->makeOrders($sellers, $buyers, count: 6, state: 'in_progress', balances: $balances);

        return $demoSub;
    }

    private function makeOrders($sellers, $buyers, int $count, string $state, array &$balances): void
    {
        foreach (range(1, $count) as $n) {
            $this->makeOrder($sellers->random(), $buyers->random(), $state, $balances);
        }
    }

    private function makeOrder(SellerProfile $seller, User $buyer, string $state, array &$balances): ?SubOrder
    {
        $product = $seller->products()->where('status', 'active')->inRandomOrder()->first();

        if (! $product) {
            return null;
        }

        $subtotal   = (int) $product->price_cents;
        $shipping   = fake()->randomElement([1990, 2490, 2990]);
        $rate       = (float) ($seller->plan?->commission_rate ?? 15);
        $commission = (int) round($subtotal * $rate / 100);
        $net        = $subtotal - $commission;
        $placedAt   = fake()->dateTimeBetween('-60 days', '-10 days');

        $order = Order::create([
            'buyer_id'         => $buyer->id,
            'code'             => Order::generateCode(),
            'status'           => $state === 'completed' ? 'completed' : 'paid',
            'payment_method'   => 'pix',
            'subtotal_cents'   => $subtotal,
            'shipping_cents'   => $shipping,
            'discount_cents'   => 0,
            'total_cents'      => $subtotal + $shipping,
            'shipping_address' => [
                'name'   => $buyer->name,
                'street' => fake()->streetAddress(),
                'city'   => fake()->city(),
                'state'  => fake()->stateAbbr(),
                'zip'    => fake()->postcode(),
            ],
            'created_at'       => $placedAt,
            'updated_at'       => $placedAt,
        ]);

        Payment::create([
            'order_id'            => $order->id,
            'gateway'             => 'mercadopago',
            'provider_payment_id' => 'fake-pix-' . $order->code,
            'method'              => 'pix',
            'status'              => 'paid',
            'amount_cents'        => $order->total_cents,
            'paid_at'             => $placedAt,
            'provider_data'       => ['fake' => true],
        ]);

        if ($state === 'completed') {
            $shippedAt   = (clone $placedAt)->modify('+2 days');
            $completedAt = (clone $shippedAt)->modify('+5 days');

            $subOrder = SubOrder::create([
                'order_id'         => $order->id,
                'seller_id'        => $seller->id,
                'status'           => 'completed',
                'subtotal_cents'   => $subtotal,
                'commission_cents' => $commission,
                'seller_net_cents' => $net,
                'shipping_cents'   => $shipping,
                'tracking_code'    => strtoupper(fake()->bothify('BR#########??')),
                'shipped_at'       => $shippedAt,
                'delivered_at'     => $completedAt,
                'completed_at'     => $completedAt,
            ]);

            // Escrow liberado (espelha App\Actions\Order\ConfirmReceipt).
            // balance_after_cents é recalculado em fixLedgerBalances() por data.
            $balances[$seller->id] = ($balances[$seller->id] ?? 0) + $net;
            LedgerEntry::create([
                'seller_id'           => $seller->id,
                'type'                => 'sale_credit',
                'amount_cents'        => $net,
                'balance_after_cents' => $balances[$seller->id],
                'description'         => "Venda liberada — Sub-pedido #{$subOrder->id}",
                'reference_type'      => SubOrder::class,
                'reference_id'        => $subOrder->id,
                'created_at'          => $completedAt,
                'updated_at'          => $completedAt,
            ]);

            $this->maybeReview($order, $subOrder, $buyer, $seller, $product, $completedAt);
        } else {
            // Em andamento: pago; enviado só quando o status é 'shipped'.
            $shipped = fake()->boolean();

            $subOrder = SubOrder::create([
                'order_id'         => $order->id,
                'seller_id'        => $seller->id,
                'status'           => $shipped ? 'shipped' : 'paid',
                'subtotal_cents'   => $subtotal,
                'commission_cents' => $commission,
                'seller_net_cents' => $net,
                'shipping_cents'   => $shipping,
                'tracking_code'    => $shipped ? strtoupper(fake()->bothify('BR#########??')) : null,
                'shipped_at'       => $shipped ? now()->subDay() : null,
            ]);
        }

        $product->update(['status' => 'sold']);

        OrderItem::create([
            'sub_order_id' => $subOrder->id,
            'product_id'   => $product->id,
            'title'        => $product->title,
            'price_cents'  => $subtotal,
            'condition'    => $product->condition,
            'image_url'    => "https://picsum.photos/seed/{$product->slug}-0/800/1000",
        ]);

        return $subOrder;
    }

    /** Recalcula o saldo acumulado do ledger por vendedor, em ordem cronológica. */
    private function fixLedgerBalances(): void
    {
        foreach (SellerProfile::has('ledgerEntries')->pluck('id') as $sellerId) {
            $running = 0;
            LedgerEntry::where('seller_id', $sellerId)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->each(function (LedgerEntry $entry) use (&$running) {
                    $running += $entry->amount_cents;
                    $entry->update(['balance_after_cents' => $running]);
                });
        }
    }

    private function seedDemoNotifications(?SubOrder $sub): void
    {
        if (! $sub) {
            return;
        }

        $sub->loadMissing(['order.buyer', 'seller.user']);
        $order      = $sub->order;
        $buyer      = $order->buyer;
        $sellerUser = $sub->seller->user;

        // Comprador de demo
        $buyer?->notify(new OrderPaidNotification($order));
        $buyer?->notify(new OrderShippedNotification($sub));

        // Vendedor de demo
        $sellerUser?->notify(new NewSaleNotification($sub));
        $sellerUser?->notify(new PayoutReleasedNotification($sub));
    }

    private function maybeReview(Order $order, SubOrder $subOrder, User $buyer, SellerProfile $seller, Product $product, \DateTimeInterface $when): void
    {
        if (! fake()->boolean(70)) {
            return;
        }

        $rating = fake()->randomElement([5, 5, 5, 4, 4, 3]);

        Review::create([
            'buyer_id'   => $buyer->id,
            'seller_id'  => $seller->id,
            'product_id' => $product->id,
            'order_id'   => $order->id,
            'rating'     => $rating,
            'comment'    => fake()->randomElement([
                'Peça linda, exatamente como descrita. Chegou rápido!',
                'Vendedora atenciosa, recomendo muito.',
                'Qualidade ótima, embalagem caprichada.',
                'Amei! Já quero comprar de novo.',
                'Produto conforme anunciado, tudo certo.',
            ]),
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }

    private function refreshSellerRatings($sellers): void
    {
        foreach ($sellers as $seller) {
            $reviews = Review::where('seller_id', $seller->id)->whereNull('removed_at');
            $count   = (clone $reviews)->count();
            $avg     = $count ? round((clone $reviews)->avg('rating'), 2) : 0;

            $seller->update(['rating_avg' => $avg, 'rating_count' => $count]);
        }
    }
}
