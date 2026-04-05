<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_requires_a_stateful_sanctum_spa_request(): void
    {
        $role = Role::factory()->create([
            'name' => 'admin',
            'description' => 'Admin role',
        ]);

        User::factory()->create([
            'email' => 'admin@igreja.local',
            'password_hash' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@igreja.local',
            'password' => 'password123',
        ]);

        $response
            ->assertBadRequest()
            ->assertJson([
                'success' => false,
                'message' => 'Stateful Sanctum SPA authentication is required.',
                'code' => 'stateful_auth_required',
            ]);
    }

    public function test_login_authenticates_an_active_user_and_updates_last_login_at(): void
    {
        $role = Role::factory()->create([
            'name' => 'admin',
            'description' => 'Admin role',
        ]);

        $user = User::factory()->create([
            'email' => 'admin@igreja.local',
            'password_hash' => Hash::make('password123'),
            'role_id' => $role->id,
            'last_login_at' => null,
        ]);

        $response = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => 'admin@igreja.local',
            'password' => 'password123',
        ]);

        $user->refresh();

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Authenticated successfully.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'is_active' => true,
                        'role' => [
                            'id' => $role->id,
                            'name' => 'admin',
                        ],
                    ],
                ],
            ]);

        $response->assertCookie(config('session.cookie'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->last_login_at);
    }

    public function test_login_rejects_invalid_credentials_with_a_clear_json_error(): void
    {
        $role = Role::factory()->create([
            'name' => 'admin',
            'description' => 'Admin role',
        ]);

        $user = User::factory()->create([
            'email' => 'admin@igreja.local',
            'password_hash' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $response = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrongpass',
        ]);

        $response
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'The provided credentials are invalid.',
                'code' => 'invalid_credentials',
            ]);

        $this->assertGuest('web');
    }

    public function test_login_blocks_inactive_users(): void
    {
        $role = Role::factory()->create([
            'name' => 'volunteer',
            'description' => 'Volunteer role',
        ]);

        $user = User::factory()->inactive()->create([
            'email' => 'inactive@igreja.local',
            'password_hash' => Hash::make('password123'),
            'role_id' => $role->id,
            'last_login_at' => null,
        ]);

        $response = $this->fromSpa()->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'message' => 'This user is inactive.',
                'code' => 'inactive_user',
            ]);

        $this->assertGuest('web');
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->fromSpa()
            ->withSession(['auth_test' => true])
            ->actingAs($user, 'web')
            ->postJson('/api/auth/logout');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully.',
                'data' => [],
            ]);

        $this->assertGuest('web');
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthenticated.',
                'code' => 'unauthenticated',
            ]);
    }

    public function test_me_returns_authenticated_user(): void
    {
        $role = Role::factory()->create([
            'name' => 'admin_test',
            'description' => 'Admin test role',
        ]);

        $user = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/auth/me');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Authenticated user loaded successfully.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'is_active' => true,
                        'role' => [
                            'id' => $role->id,
                            'name' => 'admin_test',
                            'description' => 'Admin test role',
                        ],
                    ],
                ],
            ]);
    }

    public function test_me_blocks_inactive_authenticated_users(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/auth/me');

        $response
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'message' => 'Inactive users cannot access this resource.',
                'code' => 'inactive_user',
            ]);
    }

    public function test_role_middleware_blocks_users_without_the_required_role(): void
    {
        Route::middleware(['auth:sanctum', 'role:admin'])
            ->get('/api/test-admin-only', static fn () => response()->json(['allowed' => true]));

        $memberRole = Role::factory()->create([
            'name' => 'member',
            'description' => 'Member role',
        ]);

        $user = User::factory()->create([
            'role_id' => $memberRole->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/test-admin-only');

        $response
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'message' => 'The authenticated user does not have the required role.',
                'code' => 'forbidden',
            ]);
    }

    public function test_sanctum_csrf_cookie_supports_the_local_spa_origin(): void
    {
        $response = $this
            ->withHeader('Origin', 'http://127.0.0.1:5173')
            ->get('/sanctum/csrf-cookie');

        $response->assertNoContent();
        $response->assertHeader('access-control-allow-origin', 'http://127.0.0.1:5173');
        $response->assertHeader('access-control-allow-credentials', 'true');
    }

    private function fromSpa(): static
    {
        return $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5173',
            'Referer' => 'http://127.0.0.1:5173/login',
            'Accept' => 'application/json',
        ]);
    }
}
