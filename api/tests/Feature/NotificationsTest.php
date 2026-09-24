<?php

namespace Tests\Feature;

use App\Actions\Order\ConfirmReceipt;
use App\Actions\Payment\ApprovePayment;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SubOrder;
use App\Models\User;
use App\Notifications\NewSaleNotification;
use App\Notifications\OfferAnsweredNotification;
use App\Notifications\OfferReceivedNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderShippedNotification;
use App\Notifications\PayoutReleasedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function seller(): SellerProfile
    {
        return SellerProfile::factory()->create();
    }

    private function activeProduct(SellerProfile $seller, int $price = 20000): Product
    {
        $category = Category::create(['name' => 'Categoria', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);

        return Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'price_cents' => $price,
            'status'      => 'active',
        ]);
    }

    private function pixOrderFor(User $buyer, SellerProfile $seller): SubOrder
    {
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

        Payment::create([
            'order_id'     => $order->id,
            'method'       => 'pix',
            'status'       => 'pending',
            'amount_cents' => 22000,
        ]);

        return SubOrder::create([
            'order_id'         => $order->id,
            'seller_id'        => $seller->id,
            'status'           => 'paid',
            'subtotal_cents'   => 20000,
            'commission_cents' => 3600,
            'seller_net_cents' => 16400,
            'shipping_cents'   => 2000,
        ]);
    }

    public function test_payment_approval_notifies_buyer_and_seller(): void
    {
        Notification::fake();

        $buyer    = User::factory()->create();
        $seller   = $this->seller();
        $subOrder = $this->pixOrderFor($buyer, $seller);

        app(ApprovePayment::class)->execute($subOrder->order->payment);

        Notification::assertSentTo($buyer, OrderPaidNotification::class);
        Notification::assertSentTo($seller->user, NewSaleNotification::class);
    }

    public function test_payment_approval_is_not_notified_twice(): void
    {
        Notification::fake();

        $buyer    = User::factory()->create();
        $seller   = $this->seller();
        $subOrder = $this->pixOrderFor($buyer, $seller);
        $payment  = $subOrder->order->payment;

        app(ApprovePayment::class)->execute($payment);
        app(ApprovePayment::class)->execute($payment->fresh());

        Notification::assertSentToTimes($buyer, OrderPaidNotification::class, 1);
    }

    public function test_escrow_release_notifies_seller(): void
    {
        Notification::fake();

        $buyer    = User::factory()->create();
        $seller   = $this->seller();
        $subOrder = $this->pixOrderFor($buyer, $seller);
        $subOrder->update(['status' => 'shipped', 'shipped_at' => now()->subDays(10)]);

        app(ConfirmReceipt::class)->execute($subOrder, auto: true);

        Notification::assertSentTo($seller->user, PayoutReleasedNotification::class);
    }

    public function test_shipping_notifies_buyer(): void
    {
        Notification::fake();

        $buyer    = User::factory()->create();
        $seller   = $this->seller();
        $subOrder = $this->pixOrderFor($buyer, $seller);

        Sanctum::actingAs($seller->user);

        $this->putJson("/api/v1/seller/sub-orders/{$subOrder->id}/ship", [
            'tracking_code' => 'BR123456789XY',
        ])->assertOk();

        Notification::assertSentTo($buyer, OrderShippedNotification::class);
    }

    public function test_offer_received_notifies_seller(): void
    {
        Notification::fake();

        $seller  = $this->seller();
        $product = $this->activeProduct($seller, price: 20000);
        $buyer   = User::factory()->create();

        Sanctum::actingAs($buyer);

        $this->postJson("/api/v1/products/{$product->id}/offers", [
            'amount_cents' => 16000,
        ])->assertCreated();

        Notification::assertSentTo($seller->user, OfferReceivedNotification::class);
    }

    public function test_offer_answer_notifies_buyer(): void
    {
        Notification::fake();

        $seller  = $this->seller();
        $product = $this->activeProduct($seller);
        $buyer   = User::factory()->create();

        $offer = Offer::create([
            'buyer_id'     => $buyer->id,
            'product_id'   => $product->id,
            'amount_cents' => 16000,
            'status'       => 'pending',
            'expires_at'   => now()->addHours(48),
        ]);

        Sanctum::actingAs($seller->user);

        $this->postJson("/api/v1/offers/{$offer->id}/accept")->assertOk();

        Notification::assertSentTo($buyer, OfferAnsweredNotification::class);
    }
}
