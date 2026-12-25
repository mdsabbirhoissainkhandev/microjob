<?php

namespace Tests\Feature;

use App\Enums\AssignmentDayStatus;
use App\Enums\AssignmentStatus;
use App\Enums\ProjectStatus;
use App\Models\Assignment;
use App\Models\AssignmentDay;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_start_assignment_and_tester_submits_daily_feedback(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create();
        $tester = User::factory()->create();

        $ownerToken = $owner->createToken('owner_token')->plainTextToken;
        $testerToken = $tester->createToken('tester_token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Mobile App Test',
            'description' => 'Test project',
            'category' => 'Fintech',
            'reward_per_tester' => 150000,
            'max_testers' => 1,
            'budget' => 150000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $assignment = Assignment::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'status' => AssignmentStatus::ACCEPTED,
        ]);

        for ($i = 1; $i <= 14; $i++) {
            AssignmentDay::create([
                'assignment_id' => $assignment->id,
                'day_number' => $i,
                'status' => AssignmentDayStatus::PENDING,
            ]);
        }

        // 1. Owner starts assignment
        $startResponse = $this->actingAs($owner)
            ->postJson("/api/v1/assignments/{$assignment->id}/start");

        $startResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'active',
                ],
            ]);

        $day1 = $assignment->days()->where('day_number', 1)->first();

        // 2. Tester submits Day 1
        $file = UploadedFile::fake()->image('day1_screenshot.png');
        $submitResponse = $this->actingAs($tester)
            ->postJson("/api/v1/assignments/{$assignment->id}/days/{$day1->id}/submit", [
                'screenshot' => $file,
                'feedback' => 'Tested the login screen on Pixel 8. No issues found.',
            ]);

        $submitResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'submitted',
                ],
            ]);

        // 3. Owner reviews Day 1
        $reviewResponse = $this->actingAs($owner)
            ->postJson("/api/v1/assignments/{$assignment->id}/days/{$day1->id}/review", [
                'status' => 'approved',
                'review_feedback' => 'Good details on the login test.',
            ]);

        $reviewResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'approved',
                ],
            ]);
    }

    public function test_completion_requires_all_14_days_approved(): void
    {
        $owner = User::factory()->create();
        $tester = User::factory()->create();
        $testerToken = $tester->createToken('tester_token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Complete Project',
            'description' => 'Test',
            'category' => 'Web',
            'reward_per_tester' => 100000,
            'max_testers' => 1,
            'budget' => 100000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $assignment = Assignment::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'status' => AssignmentStatus::ACTIVE,
            'start_date' => now()->subDays(14),
            'end_date' => now(),
        ]);

        // Create 13 approved days and 1 pending day
        for ($i = 1; $i <= 13; $i++) {
            AssignmentDay::create([
                'assignment_id' => $assignment->id,
                'day_number' => $i,
                'status' => AssignmentDayStatus::APPROVED,
            ]);
        }
        $day14 = AssignmentDay::create([
            'assignment_id' => $assignment->id,
            'day_number' => 14,
            'status' => AssignmentDayStatus::PENDING,
        ]);

        // Tester tries to complete
        $response = $this->withHeader('Authorization', "Bearer $testerToken")
            ->postJson("/api/v1/assignments/{$assignment->id}/complete");

        $response->assertStatus(422)
            ->assertJson(['success' => false]);

        // Approve day 14 and try again
        $day14->update(['status' => AssignmentDayStatus::APPROVED]);

        $successResponse = $this->withHeader('Authorization', "Bearer $testerToken")
            ->postJson("/api/v1/assignments/{$assignment->id}/complete");

        $successResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'completion_requested',
                ],
            ]);

        $this->assertDatabaseHas('rewards', [
            'assignment_id' => $assignment->id,
            'user_id' => $tester->id,
            'amount' => 100000,
            'status' => 'pending',
        ]);
    }
}
