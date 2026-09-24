<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_responses_carry_security_headers(): void
    {
        $this->getJson('/api/v1/plans')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
    }

    public function test_expired_token_is_rejected(): void
    {
        config(['sanctum.expiration' => 1]); // 1 minuto

        $user  = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        // Envelhece o token para além do prazo.
        $user->tokens()->update(['created_at' => now()->subMinutes(5)]);

        $this->withToken($token)->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_fresh_token_is_accepted(): void
    {
        config(['sanctum.expiration' => 10080]); // 7 dias

        $user  = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
    }
}
