<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_cannot_access_admin_routes(): void
    {
        Role::findOrCreate('buyer', 'web');
        Role::findOrCreate('admin', 'web');

        $buyer = User::factory()->create();
        $buyer->assignRole('buyer');
        Sanctum::actingAs($buyer);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/admin/stats')->assertForbidden();
    }

    public function test_seller_cannot_access_admin_routes(): void
    {
        Role::findOrCreate('seller', 'web');
        Role::findOrCreate('admin', 'web');

        $seller = User::factory()->create();
        $seller->assignRole('seller');
        Sanctum::actingAs($seller);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_admin_can_access_admin_routes(): void
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/users')->assertOk();
    }

    /** O usuário não pode se promover enviando `role` no update de perfil. */
    public function test_profile_update_cannot_escalate_role(): void
    {
        Role::findOrCreate('buyer', 'web');
        Role::findOrCreate('admin', 'web');

        $buyer = User::factory()->create();
        $buyer->assignRole('buyer');
        Sanctum::actingAs($buyer);

        $this->putJson('/api/v1/me', [
            'name'  => 'Novo Nome',
            'role'  => 'admin',
            'roles' => ['admin'],
        ])->assertOk();

        $this->assertFalse($buyer->fresh()->hasRole('admin'));
        $this->assertTrue($buyer->fresh()->hasRole('buyer'));
    }

    /** Registro sempre cria comprador — nunca admin, mesmo se o payload pedir. */
    public function test_register_never_grants_admin(): void
    {
        Role::findOrCreate('buyer', 'web');
        Role::findOrCreate('admin', 'web');

        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Fulano',
            'email'                 => 'novo@test.dev',
            'password'              => 'segredo123',
            'password_confirmation' => 'segredo123',
            'role'                  => 'admin',
        ], ['Origin' => 'http://localhost:5173'])->assertCreated();

        $user = User::where('email', 'novo@test.dev')->firstOrFail();
        $this->assertFalse($user->hasRole('admin'));
        $this->assertTrue($user->hasRole('buyer'));
    }
}
