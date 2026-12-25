<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\DisputeStatus;
use App\Enums\ProjectStatus;
use App\Enums\RewardStatus;
use App\Enums\UserRole;
use App\Enums\WithdrawalStatus;
use App\Models\Assignment;
use App\Models\Dispute;
use App\Models\Project;
use App\Models\Reward;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletAndWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_withdrawal_within_balance(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'available_balance' => 150000, // 1500.00 BDT
            'pending_balance' => 0,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/withdrawals', [
                'amount' => 100000, // 1000.00 BDT
                'payout_method' => 'bkash',
                'account_details' => [
                    'account_number' => '01711112233',
                ],
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'amount' => 100000,
                    'status' => 'requested',
                ],
            ]);

        // Available balance deducted, pending balance increased
        $wallet->refresh();
        $this->assertEquals(50000, $wallet->available_balance);
        $this->assertEquals(100000, $wallet->pending_balance);
    }

    public function test_user_cannot_withdraw_more_than_available_balance(): void
    {
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'available_balance' => 30000, // 300.00 BDT
            'pending_balance' => 0,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/withdrawals', [
                'amount' => 50000, // 500.00 BDT
                'payout_method' => 'nagad',
                'account_details' => [
                    'account_number' => '01811112233',
                ],
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_finance_admin_can_reject_and_refund_withdrawal(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'available_balance' => 0,
            'pending_balance' => 100000,
        ]);

        $financeAdmin = User::factory()->create(['role' => UserRole::FINANCE]);

        $withdrawal = Withdrawal::create([
            'user_id' => $user->id,
            'amount' => 100000,
            'payout_method' => 'bkash',
            'account_details' => ['account_number' => '01700000000'],
            'status' => WithdrawalStatus::REQUESTED,
        ]);

        $response = $this->actingAs($financeAdmin)
            ->postJson("/api/v1/admin/withdrawals/{$withdrawal->id}/process", [
                'action' => 'reject',
                'rejection_reason' => 'Invalid bKash account number.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'rejected',
                ],
            ]);

        // Assert pending was refunded back to available
        $wallet->refresh();
        $this->assertEquals(100000, $wallet->available_balance);
        $this->assertEquals(0, $wallet->pending_balance);
    }

    public function test_finance_admin_can_release_approved_reward(): void
    {
        $owner = User::factory()->create();
        $tester = User::factory()->create();
        $financeAdmin = User::factory()->create(['role' => UserRole::FINANCE]);

        $ownerWallet = Wallet::create([
            'user_id' => $owner->id,
            'available_balance' => 0,
            'pending_balance' => 200000, // Escrow held
        ]);

        $testerWallet = Wallet::create([
            'user_id' => $tester->id,
            'available_balance' => 0,
            'pending_balance' => 0,
        ]);

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Project',
            'description' => 'Desc',
            'category' => 'Web',
            'reward_per_tester' => 200000,
            'max_testers' => 1,
            'budget' => 200000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $assignment = Assignment::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'status' => AssignmentStatus::APPROVED,
        ]);

        $reward = Reward::create([
            'assignment_id' => $assignment->id,
            'user_id' => $tester->id,
            'amount' => 200000, // 2000.00 BDT
            'status' => RewardStatus::APPROVED,
        ]);

        $response = $this->actingAs($financeAdmin)
            ->postJson("/api/v1/admin/rewards/{$reward->id}/release");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'released',
                    'platform_fee' => 20000, // 10% of 200000
                    'net_amount' => 180000, // 200000 - 20000
                ],
            ]);

        // Owner escrow was debited
        $ownerWallet->refresh();
        $this->assertEquals(0, $ownerWallet->pending_balance);

        // Tester received net reward
        $testerWallet->refresh();
        $this->assertEquals(180000, $testerWallet->available_balance);
    }

    public function test_frozen_reward_cannot_be_released(): void
    {
        $owner = User::factory()->create();
        $tester = User::factory()->create();
        $financeAdmin = User::factory()->create(['role' => UserRole::FINANCE]);

        Wallet::create(['user_id' => $owner->id, 'pending_balance' => 100000]);
        Wallet::create(['user_id' => $tester->id, 'available_balance' => 0]);

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Project',
            'description' => 'Desc',
            'category' => 'Web',
            'reward_per_tester' => 100000,
            'max_testers' => 1,
            'budget' => 100000,
            'status' => ProjectStatus::ACTIVE,
        ]);

        $assignment = Assignment::create([
            'project_id' => $project->id,
            'tester_id' => $tester->id,
            'status' => AssignmentStatus::APPROVED,
        ]);

        $reward = Reward::create([
            'assignment_id' => $assignment->id,
            'user_id' => $tester->id,
            'amount' => 100000,
            'status' => RewardStatus::APPROVED,
        ]);

        // Open dispute with freeze_reward = true
        Dispute::create([
            'project_id' => $project->id,
            'assignment_id' => $assignment->id,
            'opened_by' => $owner->id,
            'reason' => 'Fraudulent submissions',
            'description' => 'Screenshots look fake',
            'status' => DisputeStatus::OPEN,
            'freeze_reward' => true,
        ]);

        $response = $this->actingAs($financeAdmin)
            ->postJson("/api/v1/admin/rewards/{$reward->id}/release");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Reward is frozen due to an open dispute.',
            ]);
    }
}
