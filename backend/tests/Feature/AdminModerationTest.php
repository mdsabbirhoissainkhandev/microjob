<?php

namespace Tests\Feature;

use App\Enums\DisputeStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Dispute;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_project_to_make_it_active(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $owner = User::factory()->create();

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Pending Project',
            'description' => 'QA description',
            'category' => 'Fintech',
            'reward_per_tester' => 100000,
            'max_testers' => 2,
            'budget' => 200000,
            'status' => ProjectStatus::PENDING_APPROVAL,
        ]);

        $response = $this->actingAs($admin)
            ->postJson("/api/v1/admin/projects/{$project->id}/approve", [
                'action' => 'approve',
                'moderation_notes' => 'Passed safety and guidelines inspection.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'active',
                    'moderation_status' => 'approved',
                ],
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'active',
            'moderation_status' => 'approved',
        ]);
    }

    public function test_non_admin_cannot_access_admin_endpoints(): void
    {
        $normalUser = User::factory()->create(['role' => UserRole::USER]);

        $response = $this->actingAs($normalUser)
            ->getJson('/api/v1/admin/stats');

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_admin_can_suspend_user_and_tokens_are_revoked(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $targetUser = User::factory()->create();
        $targetToken = $targetUser->createToken('active_token')->plainTextToken;

        Sanctum::actingAs($admin);
        $response = $this
            ->postJson("/api/v1/admin/users/{$targetUser->id}/suspend", [
                'action' => 'suspend',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'suspended',
                ],
            ]);

        $this->assertEquals(UserStatus::SUSPENDED, $targetUser->fresh()->status);
        $this->assertCount(0, $targetUser->fresh()->tokens);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'target_id' => $targetUser->id,
            'action' => 'account.suspend',
        ]);
    }

    public function test_admin_stats_endpoint_returns_aggregates(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/admin/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total_users',
                    'active_projects',
                    'pending_project_approvals',
                    'open_disputes',
                    'pending_withdrawals',
                    'total_escrow_held',
                ],
            ]);
    }

    public function test_admin_can_resolve_dispute(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $user = User::factory()->create();
        $project = Project::create([
            'owner_id' => $user->id,
            'title' => 'Disputed Project',
            'description' => 'Test',
            'category' => 'Web',
            'reward_per_tester' => 100000,
            'max_testers' => 1,
            'budget' => 100000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $dispute = Dispute::create([
            'project_id' => $project->id,
            'opened_by' => $user->id,
            'reason' => 'Delay in communication',
            'description' => 'Tester stopped replying',
            'status' => DisputeStatus::OPEN,
        ]);

        $response = $this->actingAs($admin)
            ->postJson("/api/v1/admin/disputes/{$dispute->id}/resolve", [
                'resolution' => 'refund',
                'resolution_notes' => 'Tester abandoned project; escrow refunded to owner.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'resolved',
                    'resolution' => 'refund',
                ],
            ]);
    }
}
