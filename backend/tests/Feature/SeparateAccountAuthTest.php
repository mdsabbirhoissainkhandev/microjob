<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SeparateAccountAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_registration_creates_only_worker_profile(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register/worker', $this->workerData());

        $response->assertCreated()
            ->assertJsonPath('data.user.account_type', 'worker');

        $user = User::where('email', 'worker@example.com')->firstOrFail();
        $this->assertDatabaseHas('worker_profiles', [
            'user_id' => $user->id,
            'professional_title' => 'Laravel Developer',
            'country' => 'Bangladesh',
        ]);
        $this->assertDatabaseMissing('employer_profiles', ['user_id' => $user->id]);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_employer_registration_creates_only_employer_profile(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register/employer', $this->employerData());

        $response->assertCreated()
            ->assertJsonPath('data.user.account_type', 'employer');

        $user = User::where('email', 'employer@example.com')->firstOrFail();
        $this->assertDatabaseHas('employer_profiles', [
            'user_id' => $user->id,
            'company_name' => 'Example Ltd',
            'country' => 'Bangladesh',
        ]);
        $this->assertDatabaseMissing('worker_profiles', ['user_id' => $user->id]);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_duplicate_email_is_rejected_across_account_types(): void
    {
        User::factory()->create([
            'email' => 'duplicate@example.com',
            'account_type' => AccountType::Employer,
        ]);

        $this->postJson('/api/v1/auth/register/worker', [
            ...$this->workerData(),
            'email' => 'duplicate@example.com',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_public_admin_registration_is_not_available(): void
    {
        $this->postJson('/api/v1/auth/register/admin', [
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
    }

    public function test_worker_and_employer_login_portals_accept_only_their_account_type(): void
    {
        $worker = User::factory()->create([
            'email' => 'worker-login@example.com',
            'password' => 'StrongPass123',
            'account_type' => AccountType::Worker,
        ]);
        $employer = User::factory()->create([
            'email' => 'employer-login@example.com',
            'password' => 'StrongPass123',
            'account_type' => AccountType::Employer,
        ]);

        $this->postJson('/api/v1/auth/login/worker', [
            'email' => $worker->email,
            'password' => 'StrongPass123',
        ])->assertOk()->assertJsonPath('data.user.account_type', 'worker');

        $this->postJson('/api/v1/auth/login/employer', [
            'email' => $employer->email,
            'password' => 'StrongPass123',
        ])->assertOk()->assertJsonPath('data.user.account_type', 'employer');

        $this->postJson('/api/v1/auth/login/worker', [
            'email' => $employer->email,
            'password' => 'StrongPass123',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/auth/login/employer', [
            'email' => $worker->email,
            'password' => 'StrongPass123',
        ])->assertUnprocessable();
    }

    public function test_unverified_user_can_access_protected_api_routes(): void
    {
        $user = User::factory()->unverified()->create([
            'account_type' => AccountType::Worker,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
    }

    public function test_suspended_and_banned_users_cannot_log_in(): void
    {
        foreach ([UserStatus::Suspended, UserStatus::Banned] as $status) {
            $user = User::factory()->create([
                'email' => "{$status->value}@example.com",
                'password' => 'StrongPass123',
                'status' => $status,
                'account_type' => AccountType::Worker,
            ]);

            $this->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'StrongPass123',
            ])->assertForbidden();
        }
    }

    public function test_account_type_middleware_rejects_cross_account_dashboard_access(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $employer = User::factory()->create([
            'account_type' => AccountType::Employer,
        ]);

        $this->actingAs($employer)->get('/worker/dashboard')->assertForbidden();
    }

    public function test_user_cannot_modify_account_type(): void
    {
        $user = User::factory()->create([
            'account_type' => AccountType::Worker,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->patchJson('/api/v1/me', [
            'account_type' => 'admin',
        ])->assertUnprocessable();

        $this->assertSame(AccountType::Worker, $user->fresh()->account_type);
    }

    public function test_admin_can_ban_and_reactivate_an_account_with_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['account_type' => AccountType::Employer]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/admin/users/{$target->id}/suspend", [
            'action' => 'ban',
        ])->assertOk()->assertJsonPath('data.status', 'banned');

        $this->assertSame(UserStatus::Banned, $target->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'target_id' => $target->id,
            'action' => 'account.ban',
        ]);

        $this->postJson("/api/v1/admin/users/{$target->id}/suspend", [
            'action' => 'reinstate',
        ])->assertOk()->assertJsonPath('data.status', 'active');

        $this->assertSame(UserStatus::Active, $target->fresh()->status);
    }

    public function test_email_verification_routes_are_disabled(): void
    {
        $user = User::factory()->unverified()->create([
            'account_type' => AccountType::Worker,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->post('/email/verification-notification')->assertNotFound();
        $this->withToken($token)
            ->postJson('/api/v1/auth/verify-email')
            ->assertNotFound();
        $this->withToken($token)
            ->postJson('/api/v1/auth/resend-verification')
            ->assertNotFound();
    }

    public function test_password_reset_updates_password(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'OldPassword123',
        ]);
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
            'token' => $token,
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_registration_transaction_rolls_back_on_profile_failure(): void
    {
        DB::statement("CREATE TRIGGER fail_wallet BEFORE INSERT ON wallets BEGIN SELECT RAISE(FAIL, 'forced'); END;");

        try {
            $this->postJson('/api/v1/auth/register/worker', $this->workerData())
                ->assertStatus(500);
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS fail_wallet');
        }

        $this->assertDatabaseMissing('users', ['email' => 'worker@example.com']);
        $this->assertDatabaseMissing('worker_profiles', ['user_id' => 1]);
    }

    private function workerData(): array
    {
        return [
            'name' => 'Worker User',
            'email' => 'worker@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'country' => 'Bangladesh',
            'professional_title' => 'Laravel Developer',
            'skills' => ['Laravel', 'PHP'],
            'terms' => true,
        ];
    }

    private function employerData(): array
    {
        return [
            'name' => 'Employer User',
            'email' => 'employer@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'country' => 'Bangladesh',
            'company_name' => 'Example Ltd',
            'terms' => true,
        ];
    }
}
