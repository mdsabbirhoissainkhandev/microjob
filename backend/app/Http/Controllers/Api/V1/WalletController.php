<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LedgerEntryType;
use App\Http\Controllers\Controller;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Wallet;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    use ApiResponse;

    /**
     * Return wallet balances and metrics (Endpoint #28).
     */
    public function show(Request $request): JsonResponse
    {
        $wallet = Wallet::firstOrCreate([
            'user_id' => $request->user()->id,
        ], [
            'available_balance' => 0,
            'pending_balance' => 0,
            'currency' => 'BDT',
        ]);

        $totalEarned = (int) $wallet->ledgerEntries()
            ->where('type', LedgerEntryType::REWARD_CREDIT)
            ->sum('amount');

        $totalSpent = (int) $wallet->ledgerEntries()
            ->where('type', LedgerEntryType::ESCROW_LOCK)
            ->sum('amount');

        return $this->success([
            'available_balance' => $wallet->available_balance,
            'pending_balance' => $wallet->pending_balance,
            'total_earned' => $totalEarned,
            'total_spent' => $totalSpent,
            'currency' => $wallet->currency,
        ], 'Wallet balances retrieved successfully.');
    }

    /**
     * List paginated ledger transactions for current user's wallet (Endpoint #29).
     */
    public function transactions(Request $request): JsonResponse
    {
        $wallet = Wallet::firstOrCreate(['user_id' => $request->user()->id]);

        $entries = $wallet->ledgerEntries()->latest()->paginate(20);

        return $this->success(
            LedgerEntryResource::collection($entries),
            'Ledger transactions retrieved successfully.',
            200,
            [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'total' => $entries->total(),
            ]
        );
    }
}
