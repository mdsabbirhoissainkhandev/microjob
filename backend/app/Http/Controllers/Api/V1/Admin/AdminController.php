<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DisputeStatus;
use App\Enums\ProjectStatus;
use App\Enums\RewardStatus;
use App\Enums\UserStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Dispute;
use App\Models\Project;
use App\Models\Reward;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use ApiResponse;

    /**
     * Dashboard statistics for administrators (Endpoint #44).
     */
    public function stats(): JsonResponse
    {
        $totalUsers = User::count();
        $activeProjects = Project::where('status', ProjectStatus::ACTIVE)->count();
        $pendingApprovals = Project::where('status', ProjectStatus::PENDING_APPROVAL)->count();
        $pendingRewards = Reward::where('status', RewardStatus::PENDING)->count();
        $openDisputes = Dispute::whereIn('status', [DisputeStatus::OPEN, DisputeStatus::UNDER_REVIEW])->count();
        $pendingWithdrawals = Withdrawal::where('status', WithdrawalStatus::REQUESTED)->count();
        $totalEscrowHeld = (int) Wallet::sum('pending_balance');

        return $this->success([
            'total_users' => $totalUsers,
            'active_projects' => $activeProjects,
            'pending_project_approvals' => $pendingApprovals,
            'pending_rewards' => $pendingRewards,
            'open_disputes' => $openDisputes,
            'pending_withdrawals' => $pendingWithdrawals,
            'total_escrow_held' => $totalEscrowHeld,
            'currency' => 'BDT',
        ], 'Admin metrics retrieved successfully.');
    }

    /**
     * List all projects for admin moderation.
     */
    public function projects(Request $request): JsonResponse
    {
        $query = Project::with('owner')->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $projects = $query->paginate(20);

        return $this->success(
            ProjectResource::collection($projects),
            'Projects retrieved successfully.'
        );
    }

    /**
     * Moderate and approve/reject project (Endpoint #40).
     */
    public function approveProject(Request $request, Project $project): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:approve,reject'],
            'moderation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($project->status !== ProjectStatus::PENDING_APPROVAL) {
            return $this->error('Only projects pending approval can be moderated.', 422);
        }

        $action = $request->input('action');

        if ($action === 'approve') {
            $project->update([
                'status' => ProjectStatus::ACTIVE,
                'moderation_status' => 'approved',
                'moderation_notes' => $request->moderation_notes,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return $this->success(new ProjectResource($project), 'Project approved and made active in marketplace.');
        }

        $project->update([
            'status' => ProjectStatus::REJECTED,
            'moderation_status' => 'rejected',
            'moderation_notes' => $request->moderation_notes,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return $this->success(new ProjectResource($project), 'Project rejected during moderation.');
    }

    /**
     * List all users.
     */
    public function users(Request $request): JsonResponse
    {
        $query = User::with('wallet')->latest();

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($accountType = $request->query('account_type')) {
            $query->where('account_type', $accountType);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $users = $query->paginate(20);

        return $this->success(
            UserResource::collection($users),
            'Users retrieved successfully.'
        );
    }

    /**
     * Suspend, ban, or reactivate a user account.
     */
    public function suspendUser(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:suspend,reinstate,ban'],
        ]);

        $status = match ($request->action) {
            'suspend' => UserStatus::SUSPENDED,
            'ban' => UserStatus::BANNED,
            'reinstate' => UserStatus::ACTIVE,
        };

        DB::transaction(function () use ($request, $user, $status): void {
            $user->update(['status' => $status]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'target_id' => $user->id,
                'action' => "account.{$request->action}",
                'metadata' => [
                    'previous_status' => $user->getOriginal('status'),
                    'new_status' => $status->value,
                ],
            ]);
        });

        if ($request->action !== 'reinstate') {
            $user->tokens()->delete(); // Immediately revoke all active tokens
        }

        $message = match ($request->action) {
            'suspend' => 'User account suspended successfully.',
            'ban' => 'User account banned successfully.',
            'reinstate' => 'User account reinstated successfully.',
        };

        return $this->success(new UserResource($user->fresh()), $message);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $logs = AuditLog::with(['actor', 'target'])
            ->latest()
            ->paginate(20);

        return $this->success($logs, 'Audit logs retrieved successfully.');
    }
}
