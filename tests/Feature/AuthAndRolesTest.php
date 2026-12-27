<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_an_expiring_token_and_never_the_password(): void
    {
        User::factory()->create(['email' => 'a@b.test', 'password' => 'Password123']);

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'Password123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonMissingPath('user.password');

        $this->assertNotNull(User::first()->tokens()->first()->expires_at);
        $this->withToken($response->json('token'))->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_wrong_password_is_rejected_and_attempts_are_throttled(): void
    {
        User::factory()->create(['email' => 'a@b.test']);
        $attempt = fn () => $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'nope']);

        for ($i = 0; $i < 5; $i++) {
            $attempt()->assertUnprocessable();
        }
        $attempt()->assertTooManyRequests();
    }

    public function test_protected_endpoints_require_a_token(): void
    {
        foreach (['products', 'sales', 'dashboard', 'users', 'reports/inventory'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertUnauthorized();
        }
        $this->postJson('/api/v1/users', [])->assertUnauthorized();
    }

    public function test_cashiers_cannot_administer(): void
    {
        $this->register();
        $this->cashier();
        $product = Product::factory()->create();

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', [])->assertForbidden();
        $this->postJson('/api/v1/accounts', ['name' => 'x', 'balance' => 1])->assertForbidden();
        $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
        $this->getJson('/api/v1/accounts')->assertOk();
    }

    public function test_profile_update_cannot_escalate_the_role(): void
    {
        $user = $this->cashier();
        $token = $user->createToken('t')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/v1/auth/profile', ['name' => 'New', 'email' => $user->email, 'role' => 'admin'])
            ->assertOk();

        $this->assertSame('cashier', $user->fresh()->role->value);
    }

    public function test_admin_manages_users_but_cannot_delete_or_demote_themselves(): void
    {
        $admin = $this->admin();
        $payload = ['name' => 'N', 'email' => 'n@b.test', 'role' => 'cashier', 'password' => 'Password123', 'password_confirmation' => 'Password123'];

        $id = $this->postJson('/api/v1/users', $payload)->assertCreated()->json('id');
        $this->putJson("/api/v1/users/{$admin->id}", ['name' => 'A', 'email' => $admin->email, 'role' => 'cashier'])->assertUnprocessable();
        $this->deleteJson("/api/v1/users/{$admin->id}")->assertForbidden();
        $this->deleteJson("/api/v1/users/{$id}")->assertNoContent();
    }
}
