<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserPiiExposureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_store_reviews_do_not_leak_buyer_pii(): void
    {
        $seller = SellerProfile::factory()->create();
        $buyer  = User::factory()->create([
            'email' => 'comprador-secreto@test.dev',
            'phone' => '11988887777',
        ]);
        Review::create([
            'buyer_id'  => $buyer->id,
            'seller_id' => $seller->id,
            'rating'    => 5,
            'comment'   => 'Ótima loja',
        ]);

        $res = $this->getJson("/api/v1/stores/{$seller->slug}/reviews")->assertOk();

        // Nome aparece; e-mail/telefone, não.
        $res->assertJsonFragment(['name' => $buyer->name]);
        $this->assertStringNotContainsString('comprador-secreto@test.dev', $res->getContent());
        $this->assertStringNotContainsString('11988887777', $res->getContent());
    }

    public function test_me_exposes_own_pii(): void
    {
        $user = User::factory()->create(['email' => 'eu@test.dev', 'phone' => '11970001122']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonFragment(['email' => 'eu@test.dev'])
            ->assertJsonFragment(['phone' => '11970001122']);
    }

    public function test_admin_can_see_other_users_pii(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $other = User::factory()->create(['email' => 'alvo@test.dev']);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonFragment(['email' => 'alvo@test.dev']);
    }

    public function test_offer_hides_buyer_pii_from_seller(): void
    {
        $seller   = SellerProfile::factory()->create();
        $category = Category::create(['name' => 'Cat', 'slug' => 'cat-' . Str::random(6), 'is_active' => true]);
        $product  = Product::factory()->create([
            'seller_id'   => $seller->id,
            'category_id' => $category->id,
            'brand_id'    => null,
            'status'      => 'active',
        ]);
        $buyer = User::factory()->create(['email' => 'ofertante@test.dev', 'phone' => '11960003344']);

        $offer = Offer::create([
            'buyer_id'     => $buyer->id,
            'product_id'   => $product->id,
            'amount_cents' => 10000,
            'status'       => 'pending',
            'expires_at'   => now()->addHours(48),
        ]);

        // O vendedor consulta a oferta recebida.
        Sanctum::actingAs($seller->user);

        $res = $this->getJson("/api/v1/offers/{$offer->id}")->assertOk();

        $res->assertJsonFragment(['name' => $buyer->name]);
        $this->assertStringNotContainsString('ofertante@test.dev', $res->getContent());
        $this->assertStringNotContainsString('11960003344', $res->getContent());
    }
}
