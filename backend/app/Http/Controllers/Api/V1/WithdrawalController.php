<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LedgerEntryType;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\StoreWithdrawalRequest;
use App\Http\Resources\WithdrawalResource;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\LedgerService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected LedgerService $ledgerService
    ) {}

    /**
     * Request a withdrawal from available balance (Endpoint #30).
     */
    public function store(StoreWithdrawalRequest $request): JsonResponse
    {
        $user = $request->user();
        $amount = $request->amount;

        $wallet = Wallet::where('user_id', $user->id)->firstOrFail();

        if ($wallet->available_balance < $amount) {
            return $this->error('Insufficient available balance for withdrawal.', 422);
        }

        return DB::transaction(function () use ($user, $wallet, $amount, $request) {
            $withdrawal = Withdrawal::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'payout_method' => $request->payout_method,
                'account_details' => $request->account_details,
                'status' => WithdrawalStatus::REQUESTED,
            ]);

            // Move funds from available to pending hold
            $this->ledgerService->transferAvailableToPending(
                $wallet,
                $amount,
                LedgerEntryType::WITHDRAWAL_HOLD,
                "w_hold_{$withdrawal->id}",
                $withdrawal,
                "Withdrawal hold for request #{$withdrawal->id}"
            );

            return $this->success(
                new WithdrawalResource($withdrawal),
                'Withdrawal requested successfully. Funds placed in pending hold.',
                201
            );
        });
    }

    /**
     * List all withdrawal requests submitted by current user (Endpoint #31).
     */
    public function mine(Request $request): JsonResponse
    {
        $withdrawals = Withdrawal::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return $this->success(
            WithdrawalResource::collection($withdrawals),
            'My withdrawals retrieved successfully.'
        );
    }
}
