<?php

namespace App\Services;

use App\Enums\LedgerDirection;
use App\Enums\LedgerEntryType;
use App\Exceptions\InsufficientFundsException;
use App\Models\LedgerEntry;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    /**
     * Credit funds to wallet (available or pending).
     * Idempotent based on idempotency_key.
     */
    public function credit(
        Wallet $wallet,
        int $amount,
        LedgerEntryType $type,
        string $idempotencyKey,
        ?Model $reference = null,
        ?string $description = null,
        bool $toPending = false
    ): LedgerEntry {
        return DB::transaction(function () use ($wallet, $amount, $type, $idempotencyKey, $reference, $description, $toPending) {
            // Check for duplicate transaction
            $existing = LedgerEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            if ($toPending) {
                $lockedWallet->pending_balance += $amount;
                $balanceAfter = $lockedWallet->pending_balance;
            } else {
                $lockedWallet->available_balance += $amount;
                $balanceAfter = $lockedWallet->available_balance;
            }
            $lockedWallet->save();

            return LedgerEntry::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount,
                'direction' => LedgerDirection::CREDIT,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'balance_after' => $balanceAfter,
                'description' => $description,
            ]);
        });
    }

    /**
     * Debit funds from wallet (available or pending).
     * Idempotent based on idempotency_key.
     */
    public function debit(
        Wallet $wallet,
        int $amount,
        LedgerEntryType $type,
        string $idempotencyKey,
        ?Model $reference = null,
        ?string $description = null,
        bool $fromPending = false
    ): LedgerEntry {
        return DB::transaction(function () use ($wallet, $amount, $type, $idempotencyKey, $reference, $description, $fromPending) {
            $existing = LedgerEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            if ($fromPending) {
                if ($lockedWallet->pending_balance < $amount) {
                    throw new InsufficientFundsException('Insufficient pending balance.');
                }
                $lockedWallet->pending_balance -= $amount;
                $balanceAfter = $lockedWallet->pending_balance;
            } else {
                if ($lockedWallet->available_balance < $amount) {
                    throw new InsufficientFundsException('Insufficient available balance.');
                }
                $lockedWallet->available_balance -= $amount;
                $balanceAfter = $lockedWallet->available_balance;
            }
            $lockedWallet->save();

            return LedgerEntry::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount,
                'direction' => LedgerDirection::DEBIT,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'balance_after' => $balanceAfter,
                'description' => $description,
            ]);
        });
    }

    /**
     * Move funds from available to pending (e.g. escrow lock or withdrawal hold).
     */
    public function transferAvailableToPending(
        Wallet $wallet,
        int $amount,
        LedgerEntryType $type,
        string $idempotencyKey,
        ?Model $reference = null,
        ?string $description = null
    ): LedgerEntry {
        return DB::transaction(function () use ($wallet, $amount, $type, $idempotencyKey, $reference, $description) {
            $existing = LedgerEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            if ($lockedWallet->available_balance < $amount) {
                throw new InsufficientFundsException('Insufficient available balance to lock in pending.');
            }

            $lockedWallet->available_balance -= $amount;
            $lockedWallet->pending_balance += $amount;
            $lockedWallet->save();

            return LedgerEntry::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount,
                'direction' => LedgerDirection::DEBIT,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'balance_after' => $lockedWallet->available_balance,
                'description' => $description,
            ]);
        });
    }

    /**
     * Move funds from pending to available (e.g. withdrawal rejection refund).
     */
    public function transferPendingToAvailable(
        Wallet $wallet,
        int $amount,
        LedgerEntryType $type,
        string $idempotencyKey,
        ?Model $reference = null,
        ?string $description = null
    ): LedgerEntry {
        return DB::transaction(function () use ($wallet, $amount, $type, $idempotencyKey, $reference, $description) {
            $existing = LedgerEntry::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }

            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            if ($lockedWallet->pending_balance < $amount) {
                throw new InsufficientFundsException('Insufficient pending balance to refund.');
            }

            $lockedWallet->pending_balance -= $amount;
            $lockedWallet->available_balance += $amount;
            $lockedWallet->save();

            return LedgerEntry::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount,
                'direction' => LedgerDirection::CREDIT,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference?->getKey(),
                'idempotency_key' => $idempotencyKey,
                'balance_after' => $lockedWallet->available_balance,
                'description' => $description,
            ]);
        });
    }
}
