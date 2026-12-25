<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\LedgerEntryType;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessWithdrawalRequest;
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
     * List withdrawals for finance/admin review.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Withdrawal::with(['user', 'processor']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $withdrawals = $query->latest()->paginate(20);

        return $this->success(
            WithdrawalResource::collection($withdrawals),
            'Withdrawals retrieved successfully.'
        );
    }

    /**
     * Process withdrawal: approve, reject, or mark completed (Endpoint #42).
     */
    public function process(ProcessWithdrawalRequest $request, Withdrawal $withdrawal): JsonResponse
    {
        if (in_array($withdrawal->status, [WithdrawalStatus::COMPLETED, WithdrawalStatus::REJECTED], true)) {
            return $this->error('Withdrawal has already been finalized.', 422);
        }

        $wallet = Wallet::where('user_id', $withdrawal->user_id)->firstOrFail();
        $action = $request->action;

        return DB::transaction(function () use ($withdrawal, $wallet, $action, $request) {
            if ($action === 'reject') {
                // Refund pending hold back to available balance
                $this->ledgerService->transferPendingToAvailable(
                    $wallet,
                    $withdrawal->amount,
                    LedgerEntryType::WITHDRAWAL_REFUND,
                    "w_ref_{$withdrawal->id}",
                    $withdrawal,
                    "Refund for rejected withdrawal: {$request->rejection_reason}"
                );

                $withdrawal->update([
                    'status' => WithdrawalStatus::REJECTED,
                    'rejection_reason' => $request->rejection_reason,
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                ]);

                return $this->success(new WithdrawalResource($withdrawal), 'Withdrawal rejected and funds refunded to available balance.');
            }

            if ($action === 'complete') {
                // Deduct pending hold (funds settled and sent externally)
                $this->ledgerService->debit(
                    $wallet,
                    $withdrawal->amount,
                    LedgerEntryType::WITHDRAWAL_SETTLE,
                    "w_set_{$withdrawal->id}",
                    $withdrawal,
                    "Withdrawal settled with txn ref: {$request->txn_reference}",
                    fromPending: true
                );

                $withdrawal->update([
                    'status' => WithdrawalStatus::COMPLETED,
                    'txn_reference' => $request->txn_reference,
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                ]);

                return $this->success(new WithdrawalResource($withdrawal), 'Withdrawal marked as completed with txn reference.');
            }

            // Action is approve (in progress)
            $withdrawal->update([
                'status' => WithdrawalStatus::APPROVED,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            return $this->success(new WithdrawalResource($withdrawal), 'Withdrawal marked as approved.');
        });
    }
}
