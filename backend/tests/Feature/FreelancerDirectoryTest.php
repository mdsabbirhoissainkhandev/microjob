<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreelancerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_active_workers(): void
    {
        $worker = User::factory()->create([
            'name' => 'Visible Worker',
            'account_type' => AccountType::Worker,
            'status' => UserStatus::Active,
            'skills' => ['Laravel', 'QA'],
        ]);
        WorkerProfile::create([
            'user_id' => $worker->id,
            'professional_title' => 'QA Engineer',
            'profile_completion' => 50,
        ]);

        $this->getJson('/api/v1/freelancers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $worker->id)
            ->assertJsonPath('data.0.name', 'Visible Worker')
            ->assertJsonPath('data.0.professional_title', 'QA Engineer')
            ->assertJsonPath('data.0.skills', ['Laravel', 'QA']);
    }

    public function test_non_workers_and_inactive_workers_are_excluded(): void
    {
        User::factory()->create(['account_type' => AccountType::Employer, 'status' => UserStatus::Active]);
        User::factory()->create(['account_type' => AccountType::Admin, 'status' => UserStatus::Active]);
        User::factory()->create(['account_type' => AccountType::Worker, 'status' => UserStatus::Suspended]);
        User::factory()->create(['account_type' => AccountType::Worker, 'status' => UserStatus::Banned]);

        $activeWorker = User::factory()->create([
            'account_type' => AccountType::Worker,
            'status' => UserStatus::Active,
        ]);

        $this->getJson('/api/v1/freelancers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeWorker->id);
    }

    public function test_workers_can_be_searched_by_name_skill_or_title(): void
    {
        $worker = User::factory()->create([
            'name' => 'Android Tester',
            'account_type' => AccountType::Worker,
            'status' => UserStatus::Active,
            'skills' => ['Android', 'Postman'],
        ]);
        WorkerProfile::create([
            'user_id' => $worker->id,
            'professional_title' => 'Mobile QA',
        ]);

        User::factory()->create([
            'name' => 'Backend Developer',
            'account_type' => AccountType::Worker,
            'status' => UserStatus::Active,
        ]);

        $this->getJson('/api/v1/freelancers?search=Android')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $worker->id);

        $this->getJson('/api/v1/freelancers?search=Mobile QA')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $worker->id);

        $this->getJson('/api/v1/freelancers?search=Backend')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Backend Developer');
    }

    public function test_freelancer_listing_excludes_private_fields_and_has_pagination_meta(): void
    {
        User::factory()->create([
            'account_type' => AccountType::Worker,
            'status' => UserStatus::Active,
        ]);

        $response = $this->getJson('/api/v1/freelancers')
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'total', 'per_page']]);

        $this->assertStringNotContainsString('email', $response->getContent());
        $this->assertStringNotContainsString('password', $response->getContent());
    }

    public function test_freelancer_page_renders(): void
    {
        $this->get('/freelancers')
            ->assertOk()
            ->assertSee('Find skilled freelancers');
    }
}
