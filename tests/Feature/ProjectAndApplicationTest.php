<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentStatus;
use App\Enums\ProjectStatus;
use App\Models\Application;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAndApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_draft_project(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/projects', [
                'title' => 'Mobile App Beta Testing',
                'description' => 'Test our new fintech app on Android and iOS devices.',
                'category' => 'Mobile App',
                'requirements' => 'Android 12+ or iOS 16+',
                'reward_per_tester' => 150000, // 1500.00 BDT in poisha
                'max_testers' => 5,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Mobile App Beta Testing',
                    'status' => 'draft',
                    'budget' => 750000, // 150000 * 5
                    'duration_days' => 14,
                ],
            ]);

        $this->assertDatabaseHas('projects', [
            'owner_id' => $owner->id,
            'title' => 'Mobile App Beta Testing',
            'status' => 'draft',
            'budget' => 750000,
        ]);
    }

    public function test_owner_can_update_and_submit_draft_project(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Initial Title',
            'description' => 'Initial Description',
            'category' => 'Web App',
            'reward_per_tester' => 100000,
            'max_testers' => 2,
            'budget' => 200000,
            'status' => ProjectStatus::DRAFT,
        ]);

        // 1. Update project
        $updateResponse = $this->withHeader('Authorization', "Bearer $token")
            ->patchJson("/api/v1/projects/{$project->id}", [
                'title' => 'Updated Project Title',
                'max_testers' => 4,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'Updated Project Title',
                    'budget' => 400000, // 100000 * 4
                ],
            ]);

        // 2. Submit project
        $submitResponse = $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/projects/{$project->id}/submit");

        $submitResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'pending_funding',
                ],
            ]);
    }

    public function test_non_owner_cannot_modify_project(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherToken = $otherUser->createToken('token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Protected Project',
            'description' => 'Description',
            'category' => 'Web',
            'reward_per_tester' => 50000,
            'max_testers' => 1,
            'budget' => 50000,
            'status' => ProjectStatus::DRAFT,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $otherToken")
            ->patchJson("/api/v1/projects/{$project->id}", [
                'title' => 'Hacked Title',
            ]);

        $response->assertStatus(403);
    }

    public function test_tester_can_apply_to_active_project(): void
    {
        $owner = User::factory()->create();
        $tester = User::factory()->create();
        $testerToken = $tester->createToken('token')->plainTextToken;

        $device = Device::create([
            'user_id' => $tester->id,
            'type' => 'android',
            'model' => 'Galaxy S23',
            'os_version' => 'Android 14',
        ]);

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Active Test Project',
            'description' => 'Need testers',
            'category' => 'Android',
            'reward_per_tester' => 200000,
            'max_testers' => 3,
            'budget' => 600000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $testerToken")
            ->postJson("/api/v1/projects/{$project->id}/apply", [
                'device_id' => $device->id,
                'message' => 'I have 3 years of QA experience and Galaxy S23 ready.',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'pending',
                    'tester_id' => $tester->id,
                ],
            ]);
    }

    public function test_owner_cannot_apply_to_own_project(): void
    {
        $owner = User::factory()->create();
        $ownerToken = $owner->createToken('token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'My Project',
            'description' => 'Test',
            'category' => 'Web',
            'reward_per_tester' => 100000,
            'max_testers' => 2,
            'budget' => 200000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $ownerToken")
            ->postJson("/api/v1/projects/{$project->id}/apply", [
                'message' => 'Applying to my own project',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 422,
            ]);
    }

    public function test_duplicate_application_is_prevented(): void
    {
        $owner = User::factory()->create();
        $tester = User::factory()->create();
        $testerToken = $tester->createToken('token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Active Project',
            'description' => 'Description',
            'category' => 'Mobile',
            'reward_per_tester' => 100000,
            'max_testers' => 2,
            'budget' => 200000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        Application::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'message' => 'First application',
            'status' => ApplicationStatus::PENDING,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $testerToken")
            ->postJson("/api/v1/projects/{$project->id}/apply", [
                'message' => 'Second attempt',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 422,
            ]);
    }

    public function test_owner_can_accept_application_and_create_14_day_schedule(): void
    {
        $owner = User::factory()->create();
        $ownerToken = $owner->createToken('token')->plainTextToken;
        $tester = User::factory()->create();

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Active Project',
            'description' => 'Testing project',
            'category' => 'iOS',
            'reward_per_tester' => 100000,
            'max_testers' => 2,
            'budget' => 200000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $application = Application::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'message' => 'Pick me!',
            'status' => ApplicationStatus::PENDING,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $ownerToken")
            ->postJson("/api/v1/applications/{$application->id}/accept");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'accepted',
                ],
            ]);

        $this->assertDatabaseHas('assignments', [
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'status' => 'accepted',
        ]);

        // Verify 14 daily slots were created
        $this->assertDatabaseCount('assignment_days', 14);
    }
}
