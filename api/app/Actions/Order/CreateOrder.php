<?php

namespace App\Actions\Order;

use App\Actions\Payment\ApprovePayment;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\MercadoPagoService;
use App\Services\ShippingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public function __construct(
        private MercadoPagoService $mp,
        private ApprovePayment $approvePayment,
        private ShippingService $shipping,
        private CancelOrder $cancelOrder,
    ) {}

    public function execute(User $buyer, array $data): Order
    {
        $order = DB::transaction(function () use ($buyer, $data) {
            $address = $this->resolveAddress($buyer, $data);

            $items = CartItem::with(['product.seller.plan', 'product.images'])
                ->where('user_id', $buyer->id)
                ->get()
                ->filter(fn ($i) => $i->product !== null);

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Carrinho vazio ou sem itens disponíveis.']]);
            }

            // Trava as linhas dos produtos e revalida a disponibilidade dentro da
            // transação. Um checkout concorrente do mesmo item bloqueia aqui até o
            // commit, então só um pedido consegue marcar o produto como vendido.
            $lockedStatus = Product::whereIn('id', $items->pluck('product_id'))
                ->lockForUpdate()
                ->pluck('status', 'id');

            $items = $items->filter(fn ($i) => ($lockedStatus[$i->product_id] ?? null) === 'active');

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Os itens do carrinho não estão mais disponíveis.']]);
            }

            // Subtotais por vendedor: base da comissão e do cupom (que é do vendedor).
            $sellerSubtotals = $items
                ->groupBy(fn ($i) => $i->product->seller_id)
                ->map(fn ($g) => $g->sum(fn ($i) => $i->product->price_cents));

            // O cupom pertence a um vendedor: o desconto incide apenas sobre os itens
            // do emissor e é financiado por ele (abatido do seller_net_cents adiante).
            $discountCents = 0;
            $coupon = null;
            if (! empty($data['coupon_code'])) {
                $coupon = $this->applyCoupon($data['coupon_code'], $buyer->id, $sellerSubtotals);
                $discountCents = $this->calculateDiscount($coupon, (int) $sellerSubtotals->get($coupon->seller_id, 0));
            }

            // Frete resolvido no servidor (preço pela opção escolhida), por vendedor.
            $shippingBySeller = $this->resolveShipping($data['shipping'] ?? []);

            $subtotalCents = (int) $sellerSubtotals->sum();
            $shippingCents = array_sum($shippingBySeller);
            $totalCents = $subtotalCents + $shippingCents - $discountCents;

            // Cria pedido principal
            $order = Order::create([
                'buyer_id' => $buyer->id,
                'coupon_id' => $coupon?->id,
                'code' => Order::generateCode(),
                'status' => 'pending_payment',
                'payment_method' => $data['payment_method'],
                'subtotal_cents' => $subtotalCents,
                'shipping_cents' => $shippingCents,
                'discount_cents' => $discountCents,
                'total_cents' => $totalCents,
                'shipping_address' => $address->toSnapshot(),
            ]);

            // Cria sub-pedidos por vendedor
            $grouped = $items->groupBy(fn ($i) => $i->product->seller_id);
            foreach ($grouped as $sellerId => $sellerItems) {
                $sellerSubtotal = $sellerItems->sum(fn ($i) => $i->product->price_cents);
                $commissionRate = $sellerItems->first()->product->seller->plan?->commission_rate ?? Plan::DEFAULT_COMMISSION_RATE;
                $commissionCents = (int) ($sellerSubtotal * $commissionRate / 100);

                // O vendedor emissor do cupom financia o desconto: abate do seu líquido.
                $sellerDiscount = ($coupon && (int) $coupon->seller_id === (int) $sellerId) ? $discountCents : 0;
                $sellerNetCents = $sellerSubtotal - $commissionCents - $sellerDiscount;
                $sellerShipping = $shippingBySeller[$sellerId] ?? throw ValidationException::withMessages([
                    'shipping' => ['Selecione o frete para todos os vendedores do pedido.'],
                ]);

                $subOrder = SubOrder::create([
                    'order_id' => $order->id,
                    'seller_id' => $sellerId,
                    'status' => 'pending_payment',
                    'subtotal_cents' => $sellerSubtotal,
                    'commission_cents' => $commissionCents,
                    'seller_net_cents' => $sellerNetCents,
                    'shipping_cents' => $sellerShipping,
                ]);

                foreach ($sellerItems as $item) {
                    $product = $item->product;
                    $mainImage = $product->images->first();

                    OrderItem::create([
                        'sub_order_id' => $subOrder->id,
                        'product_id' => $product->id,
                        'title' => $product->title,
                        'price_cents' => $product->price_cents,
                        'condition' => $product->condition,
                        'image_url' => $mainImage ? asset('storage/'.$mainImage->path) : null,
                    ]);

                    // Marca produto como vendido
                    $product->update(['status' => 'sold']);
                }
            }

            // Registra uso de cupom
            if ($coupon) {
                CouponUse::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $buyer->id,
                    'order_id' => $order->id,
                    'discount_cents' => $discountCents,
                ]);
                $coupon->increment('uses_count');
            }

            // Registro de pagamento pendente. A chamada ao gateway (I/O de rede)
            // fica fora da transação — ver finalizePayment().
            Payment::create([
                'order_id' => $order->id,
                'method' => $data['payment_method'],
                'status' => 'pending',
                'amount_cents' => $order->total_cents,
            ]);

            return $order;
        });

        // Fora da transação: comunica com o gateway. Em caso de falha, cancela o
        // pedido já criado (devolve os produtos à vitrine) e propaga o erro.
        try {
            $this->finalizePayment($order, $data);
        } catch (\Throwable $e) {
            $this->cancelOrder->execute($order);
            throw $e;
        }

        CartItem::where('user_id', $buyer->id)->delete();

        return $order->load(['subOrders.items', 'subOrders.seller', 'payment']);
    }

    /**
     * Valida o cupom e garante que ele se aplica ao carrinho. O cupom pertence a
     * um vendedor (seller_id): só é aceito quando há itens desse vendedor no
     * carrinho, e o mínimo incide sobre o subtotal do emissor.
     *
     * @param  Collection<int, int>  $sellerSubtotals  [seller_id => subtotal_cents]
     */
    private function applyCoupon(string $code, int $userId, Collection $sellerSubtotals): Coupon
    {
        // Lock da linha do cupom: serializa checkouts concorrentes do mesmo
        // cupom, tornando a checagem de uso + o incremento atômicos (teto global
        // e uso único por usuário).
        $coupon = Coupon::where('code', strtoupper($code))->lockForUpdate()->first();

        if (! $coupon || ! $coupon->isValid()) {
            throw ValidationException::withMessages(['coupon_code' => ['Cupom inválido ou expirado.']]);
        }

        $sellerSubtotal = (int) $sellerSubtotals->get($coupon->seller_id, 0);

        if ($sellerSubtotal === 0) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Este cupom não se aplica aos itens do carrinho.'],
            ]);
        }

        if ($sellerSubtotal < $coupon->min_order_cents) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Pedido abaixo do valor mínimo para este cupom.'],
            ]);
        }

        if (CouponUse::where('coupon_id', $coupon->id)->where('user_id', $userId)->exists()) {
            throw ValidationException::withMessages(['coupon_code' => ['Você já utilizou este cupom.']]);
        }

        return $coupon;
    }

    private function calculateDiscount(Coupon $coupon, int $subtotalCents): int
    {
        if ($coupon->type === 'percentage') {
            return (int) ($subtotalCents * $coupon->value / 100);
        }

        return min($coupon->value, $subtotalCents);
    }

    /**
     * Resolve o endereço de entrega: um endereço salvo do próprio comprador
     * (address_id, escopado) OU um endereço inline enviado no checkout. O inline
     * é deduplicado por comprador — checkouts repetidos do mesmo endereço reusam
     * a linha existente em vez de acumular duplicatas.
     */
    private function resolveAddress(User $buyer, array $data): Address
    {
        if (! empty($data['address_id'])) {
            return Address::where('user_id', $buyer->id)->findOrFail($data['address_id']);
        }

        $a = $data['address'] ?? [];

        return Address::firstOrCreate([
            'user_id' => $buyer->id,
            'name' => $a['name'],
            'phone' => $a['phone'] ?? null,
            'zip_code' => $a['zip_code'],
            'street' => $a['street'],
            'number' => $a['number'],
            'complement' => $a['complement'] ?? null,
            'neighborhood' => $a['neighborhood'],
            'city' => $a['city'],
            'state' => $a['state'],
            'country' => 'BR',
        ]);
    }

    /**
     * Resolve o frete por vendedor a partir das opções escolhidas pelo cliente.
     * O preço vem SEMPRE do servidor (ShippingService), nunca do payload — o
     * cliente só informa qual opção (id). Opção desconhecida é rejeitada.
     *
     * @return array<int|string, int> [seller_id => price_cents]
     */
    private function resolveShipping(array $shipping): array
    {
        $map = [];

        foreach ($shipping as $row) {
            $price = $this->shipping->priceForOption($row['shipping_option_id'] ?? null);

            if ($price === null) {
                throw ValidationException::withMessages([
                    'shipping' => ['Opção de frete inválida.'],
                ]);
            }

            $sellerId = $row['seller_id'];
            $map[$sellerId] = ($map[$sellerId] ?? 0) + $price;
        }

        return $map;
    }

    /**
     * Comunica com o gateway (fora da transação de criação do pedido) e preenche
     * o pagamento pendente com os dados retornados. Aprova de imediato quando o
     * gateway já devolve o pagamento pago (cartão aprovado na hora ou modo mock).
     */
    private function finalizePayment(Order $order, array $data): void
    {
        $payment = $order->payment()->firstOrFail();

        $paymentData = match ($data['payment_method']) {
            'pix' => $this->mp->createPixPayment($order),
            'credit_card' => $this->mp->createCardPayment($order, $data['card_token'] ?? ''),
            default => [],
        };

        $payment->update([
            'provider_payment_id' => $paymentData['provider_payment_id'] ?? null,
            'pix_qr_code' => $paymentData['pix_qr_code'] ?? null,
            'pix_qr_base64' => $paymentData['pix_qr_base64'] ?? null,
            'pix_expiration' => $paymentData['pix_expiration'] ?? null,
            'provider_data' => $paymentData['provider_data'] ?? null,
        ]);

        if (in_array($paymentData['status'] ?? null, ['approved', 'paid'], true)) {
            $this->approvePayment->execute($payment);
        }
    }
}
