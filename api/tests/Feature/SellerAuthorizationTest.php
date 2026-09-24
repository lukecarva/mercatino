<?php

namespace Tests\Feature;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SellerAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_cannot_access_seller_routes(): void
    {
        Role::findOrCreate('buyer', 'web');
        Role::findOrCreate('seller', 'web');

        $buyer = User::factory()->create();
        $buyer->assignRole('buyer');
        Sanctum::actingAs($buyer);

        $this->getJson('/api/v1/seller/products')->assertForbidden();
        $this->getJson('/api/v1/seller/balance')->assertForbidden();
        $this->getJson('/api/v1/seller/metrics')->assertForbidden();
    }

    public function test_onboarding_is_reachable_by_non_seller(): void
    {
        Role::findOrCreate('seller', 'web');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Não deve ser barrado por role:seller — é o fluxo de virar vendedor.
        // Sem payload válido, o esperado é validação (422), nunca 403.
        $this->postJson('/api/v1/seller/onboarding', [])
            ->assertStatus(422);
    }

    public function test_seller_can_access_seller_routes(): void
    {
        Role::findOrCreate('seller', 'web');

        $seller = User::factory()->create();
        $seller->assignRole('seller');
        SellerProfile::factory()->create(['user_id' => $seller->id]);
        Sanctum::actingAs($seller);

        $this->getJson('/api/v1/seller/products')->assertOk();
    }
}
