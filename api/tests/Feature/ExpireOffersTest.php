<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExpireOffersTest extends TestCase
{
    use RefreshDatabase;

    private function offer(string $status, \DateTimeInterface $expiresAt): Offer
    {
        $seller   = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Categoria', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);
        $product  = Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'status'      => 'active',
        ]);

        return Offer::create([
            'buyer_id'     => User::factory()->create()->id,
            'product_id'   => $product->id,
            'amount_cents' => 10000,
            'status'       => $status,
            'expires_at'   => $expiresAt,
        ]);
    }

    public function test_expires_pending_offers_past_due(): void
    {
        $offer = $this->offer('pending', now()->subHour());

        $this->artisan('offers:expire')->assertSuccessful();

        $this->assertSame('expired', $offer->fresh()->status);
    }

    public function test_keeps_pending_offers_within_window(): void
    {
        $offer = $this->offer('pending', now()->addHours(10));

        $this->artisan('offers:expire')->assertSuccessful();

        $this->assertSame('pending', $offer->fresh()->status);
    }

    public function test_does_not_touch_already_answered_offers(): void
    {
        $offer = $this->offer('accepted', now()->subDay());

        $this->artisan('offers:expire')->assertSuccessful();

        $this->assertSame('accepted', $offer->fresh()->status);
    }
}
