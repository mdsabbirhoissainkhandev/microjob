<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_successfully(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Alice Tester',
            'email' => 'alice@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'Bearer',
                    'user' => [
                        'name' => 'Alice Tester',
                        'email' => 'alice@example.com',
                        'role' => 'user',
                        'status' => 'active',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'alice@example.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('wallets', [
            'available_balance' => 0,
            'pending_balance' => 0,
        ]);
    }

    public function test_user_registration_requires_valid_data(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 422,
            ]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'bob@example.com',
            'password' => 'password123',
            'role' => UserRole::USER,
            'status' => UserStatus::ACTIVE,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'bob@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => 'bob@example.com',
                    ],
                ],
            ]);
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'banned@example.com',
            'password' => 'password123',
            'status' => UserStatus::SUSPENDED,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'banned@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 403,
            ]);
    }

    public function test_authenticated_user_can_access_me_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Charlie Owner',
            'email' => 'charlie@example.com',
        ]);

        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'Charlie Owner',
                    'email' => 'charlie@example.com',
                ],
            ]);
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->patchJson('/api/v1/me', [
                'name' => 'Updated Name',
                'country' => 'Bangladesh',
                'bio' => 'Senior QA Specialist',
                'skills' => ['Laravel', 'Manual Testing', 'API Testing'],
                'experience' => '5 years',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Updated Name',
                    'country' => 'Bangladesh',
                    'bio' => 'Senior QA Specialist',
                    'skills' => ['Laravel', 'Manual Testing', 'API Testing'],
                ],
            ]);
    }

    public function test_user_can_manage_devices(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        // 1. Add device
        $addResponse = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/me/devices', [
                'type' => 'android',
                'model' => 'Pixel 8 Pro',
                'os_version' => 'Android 14',
            ]);

        $addResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'type' => 'android',
                    'model' => 'Pixel 8 Pro',
                    'os_version' => 'Android 14',
                ],
            ]);

        $deviceId = $addResponse->json('data.id');

        // 2. List devices
        $listResponse = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/me/devices');

        $listResponse->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // 3. Delete device
        $deleteResponse = $this->withHeader('Authorization', "Bearer $token")
            ->deleteJson("/api/v1/me/devices/$deviceId");

        $deleteResponse->assertStatus(200);
        $this->assertDatabaseMissing('devices', ['id' => $deviceId]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertCount(0, $user->fresh()->tokens);
    }
}
