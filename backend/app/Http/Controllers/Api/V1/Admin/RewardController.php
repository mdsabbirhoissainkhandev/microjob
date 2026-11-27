<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DisputeStatus;
use App\Enums\LedgerEntryType;
use App\Enums\RewardStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RewardResource;
use App\Models\Dispute;
use App\Models\Reward;
use App\Models\Wallet;
use App\Services\LedgerService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RewardController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected LedgerService $ledgerService
    ) {}

    /**
     * List rewards for finance management.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reward::with(['user', 'assignment.project']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $rewards = $query->latest()->paginate(20);

        return $this->success(
            RewardResource::collection($rewards),
            'Rewards retrieved successfully.'
        );
    }

    /**
     * Release approved reward to tester wallet via ledger (Endpoint #41).
     * Idempotent and checks for dispute freeze.
     */
    public function release(Request $request, Reward $reward): JsonResponse
    {
        if ($reward->status === RewardStatus::RELEASED) {
            return $this->success(new RewardResource($reward), 'Reward already released.');
        }

        if ($reward->status !== RewardStatus::APPROVED) {
            return $this->error('Only approved rewards can be released.', 422);
        }

        // Check if there is an active dispute freezing the reward
        $isFrozen = Dispute::where(function ($q) use ($reward) {
            $q->where('assignment_id', $reward->assignment_id)
                ->orWhere('project_id', $reward->assignment->project_id);
        })
            ->where('freeze_reward', true)
            ->whereIn('status', [DisputeStatus::OPEN, DisputeStatus::UNDER_REVIEW])
            ->exists();

        if ($isFrozen) {
            return $this->error('Reward is frozen due to an open dispute.', 422);
        }

        return DB::transaction(function () use ($reward, $request) {
            $commissionPercent = config('marketplace.commission_percentage', 10);
            $fee = (int) round(($reward->amount * $commissionPercent) / 100);
            $netAmount = $reward->amount - $fee;

            $reward->update([
                'status' => RewardStatus::RELEASED,
                'platform_fee' => $fee,
                'net_amount' => $netAmount,
                'released_by' => $request->user()->id,
                'released_at' => now(),
            ]);

            $ownerWallet = Wallet::firstOrCreate(['user_id' => $reward->assignment->project->owner_id]);
            $testerWallet = Wallet::firstOrCreate(['user_id' => $reward->user_id]);

            // Release escrow from owner pending balance
            $this->ledgerService->debit(
                $ownerWallet,
                $reward->amount,
                LedgerEntryType::ESCROW_RELEASE,
                "escrow_rel_{$reward->id}",
                $reward,
                "Escrow release for assignment #{$reward->assignment_id}",
                fromPending: true
            );

            // Credit net reward to tester available balance
            $this->ledgerService->credit(
                $testerWallet,
                $netAmount,
                LedgerEntryType::REWARD_CREDIT,
                "reward_cred_{$reward->id}",
                $reward,
                "Earned reward for assignment #{$reward->assignment_id}"
            );

            return $this->success(
                new RewardResource($reward->fresh(['user', 'assignment'])),
                'Reward released to tester wallet successfully.'
            );
        });
    }
}
