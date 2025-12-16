<?php

namespace Tests\Feature;

use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // Register Tests

    /**
     * A basic feature test example.
     */
    public function test_user_can_registrate_with_valid_data(): void
    {
        $role = Role::create(['name' => 'admin', 'label' => 'Administrador']);

        $payload = [
            'name' => 'Test User',
            'email' => 'test@email.com',
            'password' => 'Teste1234!!',
            'role_id' => $role->id,
        ];

        $response = $this->postJson('/api/auth/register', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('users', ['email' => 'test@email.com']);

        $response->assertJsonStructure([
            'error',
            'message',
            'data' => [
                'user',
                'token',
            ],
        ]);
    }

    public function test_user_cannot_register_with_invalid_data(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Novo Usuario',
            'email' => 'invalido',
        ]);

        $response->assertStatus(422);
    }

    // Login Tests

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('MyPassword123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'MyPassword123!',
        ]);

        $user_resource_keys = array_keys((new UserResource($user))->resolve());

        $response->assertStatus(200)->assertJsonStructure([
            'error',
            'message',
            'data' => [
                'user' => $user_resource_keys,
                'token',
            ],
        ]);
    }

    public function test_user_cannot_login_with_incorrect_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('MyPassword123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'WrongPassword123!',
        ]);

        $response->assertStatus(422);

        $response->assertJsonStructure([
            'error',
            'message',
            'data' => [
                'email',
            ],
        ]);
    }

    public function test_user_can_access_own_profile(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/auth/me');

        $user_resource_keys = array_keys((new UserResource($user))->resolve());

        $response->assertStatus(200)->assertJsonStructure([
            'error',
            'message',
            'data' => $user_resource_keys,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_profile()
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertStatus(401);

        $response->assertJsonStructure([
            'error',
            'message',
            'data',
        ]);
    }
}
