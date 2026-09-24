<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    /** Header que marca a requisição como vinda do SPA (domínio stateful). */
    private array $spa = ['Origin' => 'http://localhost:5173'];

    public function test_login_does_not_return_a_bearer_token(): void
    {
        User::factory()->create([
            'email'    => 'c@test.dev',
            'password' => bcrypt('segredo123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'c@test.dev',
            'password' => 'segredo123',
        ], $this->spa)
            ->assertOk()
            ->assertJsonMissingPath('token')
            ->assertJsonPath('data.email', 'c@test.dev');
    }

    public function test_login_from_spa_authenticates_the_session(): void
    {
        User::factory()->create([
            'email'    => 'c@test.dev',
            'password' => bcrypt('segredo123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'c@test.dev',
            'password' => 'segredo123',
        ], $this->spa)->assertOk();

        $this->assertAuthenticated('web');
    }

    public function test_register_from_spa_authenticates_the_session(): void
    {
        Role::findOrCreate('buyer', 'web');

        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Fulano',
            'email'                 => 'novo@test.dev',
            'password'              => 'segredo123',
            'password_confirmation' => 'segredo123',
        ], $this->spa)->assertCreated();

        $this->assertAuthenticated('web');
    }

    public function test_logout_clears_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/v1/auth/logout', [], $this->spa)
            ->assertOk();

        $this->assertGuest('web');
    }

    public function test_csrf_cookie_endpoint_is_available(): void
    {
        $this->get('/sanctum/csrf-cookie', $this->spa)->assertNoContent();
    }

    public function test_login_regenerates_the_session_id(): void
    {
        User::factory()->create([
            'email'    => 'c@test.dev',
            'password' => bcrypt('segredo123'),
        ]);

        // Estabelece uma sessão pré-login (ID que um atacante poderia fixar).
        $this->get('/sanctum/csrf-cookie', $this->spa);
        $before = session()->getId();

        $this->postJson('/api/v1/auth/login', [
            'email'    => 'c@test.dev',
            'password' => 'segredo123',
        ], $this->spa)->assertOk();

        // Anti-fixation: o ID da sessão deve mudar após autenticar.
        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticated('web');
    }

    public function test_logout_invalidates_the_session_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web');
        $this->get('/sanctum/csrf-cookie', $this->spa);
        $before = session()->getId();

        $this->postJson('/api/v1/auth/logout', [], $this->spa)->assertOk();

        $this->assertNotSame($before, session()->getId());
        $this->assertGuest('web');
    }

    public function test_csrf_cookie_is_rate_limited(): void
    {
        // 60 chamadas por minuto por IP são permitidas; a 61ª é bloqueada.
        for ($i = 0; $i < 60; $i++) {
            $this->get('/sanctum/csrf-cookie', $this->spa)->assertNoContent();
        }

        $this->get('/sanctum/csrf-cookie', $this->spa)->assertStatus(429);
    }
}
