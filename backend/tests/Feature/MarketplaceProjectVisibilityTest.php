<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceProjectVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function makeProject(array $overrides = []): Project
    {
        $owner = $overrides['owner'] ?? User::factory()->create(['account_type' => AccountType::Employer]);

        return Project::create(array_merge([
            'owner_id' => $owner->id,
            'title' => 'Active Testing Project',
            'description' => 'Description for active project',
            'category' => 'Mobile App',
            'requirements' => 'Android 12+',
            'reward_per_tester' => 100000,
            'max_testers' => 3,
            'budget' => 300000,
            'duration_days' => 14,
            'status' => ProjectStatus::ACTIVE,
        ], $overrides));
    }

    public function test_worker_can_browse_active_projects(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $project = $this->makeProject(['title' => 'Visible Active Project']);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $project->id)
            ->assertJsonPath('data.0.title', 'Visible Active Project');
    }

    public function test_non_active_projects_are_not_visible_in_marketplace(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);

        foreach ([
            ProjectStatus::DRAFT,
            ProjectStatus::PENDING_FUNDING,
            ProjectStatus::PENDING_APPROVAL,
            ProjectStatus::REJECTED,
            ProjectStatus::CANCELLED,
            ProjectStatus::COMPLETED,
        ] as $status) {
            $this->makeProject([
                'title' => "Hidden {$status->value} Project",
                'status' => $status,
            ]);
        }

        $active = $this->makeProject(['title' => 'Only Active Visible']);

        $response = $this->actingAs($worker)->getJson('/api/v1/projects');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_worker_can_search_active_projects(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $this->makeProject(['title' => 'Payment Flow QA']);
        $this->makeProject(['title' => 'Navigation GPS Test']);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects?search=Payment')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Payment Flow QA');
    }

    public function test_worker_can_filter_by_category(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $this->makeProject(['title' => 'Mobile Test', 'category' => 'Mobile App']);
        $this->makeProject(['title' => 'Web Test', 'category' => 'Web App']);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects?category=Mobile+App')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Mobile Test');
    }

    public function test_clearing_filters_restores_all_eligible_projects(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $this->makeProject(['title' => 'Mobile Test', 'category' => 'Mobile App']);
        $this->makeProject(['title' => 'Web Test', 'category' => 'Web App']);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects?search=NoMatch')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($worker)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_empty_result_returns_success_envelope_and_pagination_meta(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', [])
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'total', 'per_page']]);
    }

    public function test_employer_project_becomes_visible_after_funding_and_admin_approval(): void
    {
        $employer = User::factory()->create(['account_type' => AccountType::Employer]);
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $project = $this->makeProject([
            'owner' => $employer,
            'title' => 'New Employer Project',
            'status' => ProjectStatus::DRAFT,
        ]);

        // Draft is not visible to workers.
        $this->actingAs($worker)->getJson('/api/v1/projects')->assertJsonCount(0, 'data');

        // Simulate funded -> pending approval (payment callback outcome).
        $project->update(['status' => ProjectStatus::PENDING_APPROVAL, 'funded_at' => now()]);
        $this->actingAs($worker)->getJson('/api/v1/projects')->assertJsonCount(0, 'data');

        // Admin approves.
        $this->actingAs($admin)
            ->postJson("/api/v1/admin/projects/{$project->id}/approve", [
                'action' => 'approve',
                'moderation_notes' => 'Approved',
            ])
            ->assertOk();

        $this->actingAs($worker)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $project->id)
            ->assertJsonPath('data.0.status', 'active');
    }

    public function test_admin_reject_marks_project_rejected_and_hidden(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);

        $project = $this->makeProject([
            'title' => 'Rejected Project',
            'status' => ProjectStatus::PENDING_APPROVAL,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/projects/{$project->id}/approve", [
                'action' => 'reject',
                'moderation_notes' => 'Policy violation',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'rejected',
            'moderation_status' => 'rejected',
        ]);

        $this->actingAs($worker)
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_only_pending_approval_projects_can_be_moderated(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $draft = $this->makeProject(['status' => ProjectStatus::DRAFT]);

        $this->actingAs($admin)
            ->postJson("/api/v1/admin/projects/{$draft->id}/approve", ['action' => 'approve'])
            ->assertStatus(422);
    }

    public function test_admin_pending_projects_filter_returns_pending_approval(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);
        $this->makeProject(['title' => 'Draft', 'status' => ProjectStatus::DRAFT]);
        $pending = $this->makeProject(['title' => 'Pending', 'status' => ProjectStatus::PENDING_APPROVAL]);

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/projects?status=pending_approval')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);
    }

    public function test_worker_cannot_view_draft_project_details(): void
    {
        $owner = User::factory()->create(['account_type' => AccountType::Employer]);
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $draft = $this->makeProject(['owner' => $owner, 'status' => ProjectStatus::DRAFT]);

        $this->actingAs($worker)
            ->getJson("/api/v1/projects/{$draft->id}")
            ->assertStatus(403);
    }

    public function test_worker_can_view_active_project_details(): void
    {
        $worker = User::factory()->create(['account_type' => AccountType::Worker]);
        $project = $this->makeProject(['title' => 'Active Detail Project']);

        $this->actingAs($worker)
            ->getJson("/api/v1/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Active Detail Project')
            ->assertJsonPath('data.status', 'active');
    }
}
