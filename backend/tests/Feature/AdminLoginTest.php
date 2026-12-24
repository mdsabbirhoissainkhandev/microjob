<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_renders(): void
    {
        $this->get('/login/admin')
            ->assertOk()
            ->assertSee('Admin login');
    }

    public function test_admin_can_log_in_and_reach_admin_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'StrongPass123',
            'account_type' => AccountType::Admin,
            'role' => UserRole::Admin,
        ]);

        $this->post('/login/admin', [
            'email' => 'admin@example.com',
            'password' => 'StrongPass123',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
    }

    public function test_non_admin_cannot_use_admin_login(): void
    {
        User::factory()->create([
            'email' => 'employer@example.com',
            'password' => 'StrongPass123',
            'account_type' => AccountType::Employer,
            'role' => UserRole::User,
        ]);

        $this->from('/login/admin')->post('/login/admin', [
            'email' => 'employer@example.com',
            'password' => 'StrongPass123',
        ])->assertRedirect('/login/admin');

        $this->assertGuest();
    }
}
