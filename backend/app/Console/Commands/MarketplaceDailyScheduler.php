<?php

namespace App\Console\Commands;

use App\Enums\AssignmentStatus;
use App\Enums\LedgerEntryType;
use App\Enums\ProjectStatus;
use App\Models\Assignment;
use App\Models\Project;
use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarketplaceDailyScheduler extends Command
{
    protected $signature = 'marketplace:daily-scheduler';
    protected $description = 'Daily maintenance: expire stalled assignments and process refunds for cancelled projects';

    public function handle(LedgerService $ledgerService): int
    {
        $this->info('Starting marketplace daily scheduler...');

        // 1. Expire stalled assignments
        $expiredCount = Assignment::where('status', AssignmentStatus::ACTIVE)
            ->whereNotNull('end_date')
            ->where('end_date', '<', now())
            ->update([
                'status' => AssignmentStatus::EXPIRED,
            ]);

        $this->info("Expired {$expiredCount} stalled assignments.");

        // 2. Refund unused escrow on cancelled projects
        $cancelledProjects = Project::where('status', ProjectStatus::CANCELLED)->get();

        foreach ($cancelledProjects as $project) {
            DB::transaction(function () use ($project, $ledgerService) {
                $ownerWallet = Wallet::where('user_id', $project->owner_id)->first();
                if (! $ownerWallet || $ownerWallet->pending_balance <= 0) {
                    return;
                }

                // Check remaining escrow
                $unusedEscrow = $ownerWallet->pending_balance;
                if ($unusedEscrow > 0) {
                    $ledgerService->transferPendingToAvailable(
                        $ownerWallet,
                        $unusedEscrow,
                        LedgerEntryType::ESCROW_RELEASE,
                        "refund_cancel_prj_{$project->id}",
                        $project,
                        "Escrow refund for cancelled project #{$project->id}"
                    );
                    $this->info("Refunded {$unusedEscrow} poisha to owner of project #{$project->id}.");
                }
            });
        }

        $this->info('Marketplace daily scheduler finished successfully.');

        return Command::SUCCESS;
    }
}
