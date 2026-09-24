<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_blocked_after_five_attempts(): void
    {
        $payload = ['email' => 'alvo@test.dev', 'password' => 'senha-errada'];

        // 5 tentativas inválidas são permitidas (422 = credenciais inválidas).
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', $payload)->assertStatus(422);
        }

        // A 6ª é barrada pelo throttle.
        $this->postJson('/api/v1/auth/login', $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_legitimate_registration_works_within_limit(): void
    {
        Role::findOrCreate('buyer', 'web');

        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Fulano',
            'email'                 => 'novo@test.dev',
            'password'              => 'segredo123',
            'password_confirmation' => 'segredo123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'novo@test.dev']);
    }

    public function test_successful_login_is_not_blocked(): void
    {
        User::factory()->create([
            'email'    => 'ok@test.dev',
            'password' => bcrypt('segredo123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'ok@test.dev',
            'password' => 'segredo123',
        ])->assertOk();
    }
}
