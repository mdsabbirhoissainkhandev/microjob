<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $duplicateWalletExists = DB::table('wallets')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateWalletExists) {
            throw new RuntimeException(
                'The one-wallet-per-user constraint was not added because duplicate wallets exist. Review wallet records before retrying this migration.'
            );
        }

        Schema::table('wallets', function (Blueprint $table) {
            $table->unique('user_id');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $invalidDataExists = DB::table('wallets')
            ->where(function ($query) {
                $query->where('available_balance', '<', 0)
                    ->orWhere('pending_balance', '<', 0);
            })
            ->exists()
            || DB::table('projects')
                ->where(function ($query) {
                    $query->where('reward_per_tester', '<', 0)
                        ->orWhere('budget', '<', 0)
                        ->orWhere('max_testers', '<', 1)
                        ->orWhere('duration_days', '<', 1);
                })
                ->exists()
            || DB::table('assignment_days')
                ->where(function ($query) {
                    $query->where('day_number', '<', 1)
                        ->orWhere('day_number', '>', 14);
                })
                ->exists()
            || DB::table('ledger_entries')
                ->where(function ($query) {
                    $query->where('amount', '<', 0)
                        ->orWhere('balance_after', '<', 0);
                })
                ->exists()
            || DB::table('worker_profiles')
                ->where(function ($query) {
                    $query->where('profile_completion', '<', 0)
                        ->orWhere('profile_completion', '>', 100);
                })
                ->exists()
            || DB::table('payments')->where('amount', '<', 0)->exists()
            || DB::table('withdrawals')->where('amount', '<=', 0)->exists()
            || DB::table('rewards')
                ->where(function ($query) {
                    $query->where('amount', '<', 0)
                        ->orWhere('platform_fee', '<', 0)
                        ->orWhere('net_amount', '<', 0);
                })
                ->exists()
            || DB::table('reviews')
                ->where(function ($query) {
                    $query->where('rating', '<', 1)
                        ->orWhere('rating', '>', 5);
                })
                ->exists();

        if ($invalidDataExists) {
            throw new RuntimeException(
                'Integrity constraints were not added because existing marketplace data violates a required range. Review and repair the reported table data before retrying this migration.'
            );
        }

        $constraints = [
            'ALTER TABLE wallets ADD CONSTRAINT wallets_balances_nonnegative CHECK (available_balance >= 0 AND pending_balance >= 0)',
            'ALTER TABLE projects ADD CONSTRAINT projects_budget_reward_nonnegative CHECK (reward_per_tester >= 0 AND budget >= 0)',
            'ALTER TABLE projects ADD CONSTRAINT projects_max_testers_positive CHECK (max_testers >= 1)',
            'ALTER TABLE projects ADD CONSTRAINT projects_duration_positive CHECK (duration_days IS NULL OR duration_days >= 1)',
            'ALTER TABLE assignment_days ADD CONSTRAINT assignment_days_number_range CHECK (day_number BETWEEN 1 AND 14)',
            'ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_amounts_nonnegative CHECK (amount >= 0 AND balance_after >= 0)',
            'ALTER TABLE worker_profiles ADD CONSTRAINT worker_profiles_completion_range CHECK (profile_completion BETWEEN 0 AND 100)',
            'ALTER TABLE payments ADD CONSTRAINT payments_amount_nonnegative CHECK (amount >= 0)',
            'ALTER TABLE withdrawals ADD CONSTRAINT withdrawals_amount_positive CHECK (amount > 0)',
            'ALTER TABLE rewards ADD CONSTRAINT rewards_amounts_nonnegative CHECK (amount >= 0 AND (platform_fee IS NULL OR platform_fee >= 0) AND (net_amount IS NULL OR net_amount >= 0))',
            'ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5)',
        ];

        foreach ($constraints as $constraint) {
            DB::statement($constraint);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $constraints = [
                'ALTER TABLE reviews DROP CONSTRAINT reviews_rating_range',
                'ALTER TABLE rewards DROP CONSTRAINT rewards_amounts_nonnegative',
                'ALTER TABLE withdrawals DROP CONSTRAINT withdrawals_amount_positive',
                'ALTER TABLE payments DROP CONSTRAINT payments_amount_nonnegative',
                'ALTER TABLE worker_profiles DROP CONSTRAINT worker_profiles_completion_range',
                'ALTER TABLE ledger_entries DROP CONSTRAINT ledger_entries_amounts_nonnegative',
                'ALTER TABLE assignment_days DROP CONSTRAINT assignment_days_number_range',
                'ALTER TABLE projects DROP CONSTRAINT projects_duration_positive',
                'ALTER TABLE projects DROP CONSTRAINT projects_max_testers_positive',
                'ALTER TABLE projects DROP CONSTRAINT projects_budget_reward_nonnegative',
                'ALTER TABLE wallets DROP CONSTRAINT wallets_balances_nonnegative',
            ];

            foreach ($constraints as $constraint) {
                DB::statement($constraint);
            }
        }

        Schema::table('wallets', function (Blueprint $table) {
            $table->dropUnique('wallets_user_id_unique');
        });
    }
};
