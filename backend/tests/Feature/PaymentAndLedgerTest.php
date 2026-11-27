<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\LedgerEntryType;
use App\Enums\ProjectStatus;
use App\Exceptions\InsufficientFundsException;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAndLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_initiate_project_funding(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('token')->plainTextToken;

        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Project for Funding',
            'description' => 'Test Desc',
            'category' => 'Web',
            'reward_per_tester' => 100000,
            'max_testers' => 3,
            'budget' => 300000, // 3000.00 BDT
            'status' => ProjectStatus::DRAFT,
        ]);

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/projects/{$project->id}/fund");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'gateway_url' => true,
                    'tran_id' => true,
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
            'amount' => 300000,
            'status' => 'pending',
        ]);
    }

    public function test_webhook_validates_payment_and_locks_escrow_in_ledger(): void
    {
        $owner = User::factory()->create();
        $project = Project::create([
            'owner_id' => $owner->id,
            'title' => 'Escrow Project',
            'description' => 'Description',
            'category' => 'Android',
            'reward_per_tester' => 100000,
            'max_testers' => 1,
            'budget' => 100000,
            'status' => ProjectStatus::PENDING_FUNDING,
        ]);

        $payment = Payment::create([
            'project_id' => $project->id,
            'user_id' => $owner->id,
            'tran_id' => 'TEST_TRAN_12345',
            'amount' => 100000,
            'status' => 'pending',
        ]);

        // Fake gateway validation to always return true
        $fakeGateway = $this->createMock(PaymentGatewayInterface::class);
        $fakeGateway->method('validatePayment')->willReturn(true);
        $this->app->instance(PaymentGatewayInterface::class, $fakeGateway);

        $response = $this->postJson('/api/v1/webhooks/sslcommerz/ipn', [
            'tran_id' => 'TEST_TRAN_12345',
            'val_id' => 'VAL_998877',
            'status' => 'VALID',
            'bank_tran_id' => 'BANK_TXN_001',
            'card_type' => 'VISA',
            'card_brand' => 'DBBL',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Assert payment is validated
        $this->assertDatabaseHas('payments', [
            'tran_id' => 'TEST_TRAN_12345',
            'status' => 'validated',
            'val_id' => 'VAL_998877',
        ]);

        // Assert project moved to pending_approval
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'pending_approval',
        ]);

        // Assert ledger has deposit and escrow lock
        $wallet = Wallet::where('user_id', $owner->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(100000, $wallet->pending_balance);
        $this->assertEquals(0, $wallet->available_balance);

        $this->assertDatabaseHas('ledger_entries', [
            'wallet_id' => $wallet->id,
            'type' => 'deposit',
            'amount' => 100000,
        ]);

        $this->assertDatabaseHas('ledger_entries', [
            'wallet_id' => $wallet->id,
            'type' => 'escrow_lock',
            'amount' => 100000,
        ]);

        // Assert duplicate webhook callback is idempotent
        $duplicateResponse = $this->postJson('/api/v1/webhooks/sslcommerz/ipn', [
            'tran_id' => 'TEST_TRAN_12345',
            'val_id' => 'VAL_998877',
            'status' => 'VALID',
        ]);

        $duplicateResponse->assertStatus(200);
        $this->assertDatabaseCount('ledger_entries', 2); // No extra entries created
    }

    public function test_ledger_service_prevents_insufficient_funds_debit(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::create([
            'user_id' => $user->id,
            'available_balance' => 5000, // 50.00 BDT
            'pending_balance' => 0,
        ]);

        $ledgerService = app(LedgerService::class);

        $this->expectException(InsufficientFundsException::class);

        $ledgerService->debit(
            $wallet,
            10000, // Attempting to debit 100.00 BDT
            LedgerEntryType::WITHDRAWAL_HOLD,
            'insufficient_test_key'
        );
    }
}
