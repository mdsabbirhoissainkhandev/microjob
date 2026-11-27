<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DisputeStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\UserResource;
use App\Models\Dispute;
use App\Models\Project;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $openDisputes = Dispute::whereIn('status', [DisputeStatus::OPEN, DisputeStatus::UNDER_REVIEW])->count();
        $pendingWithdrawals = Withdrawal::where('status', WithdrawalStatus::REQUESTED)->count();
        $totalEscrowHeld = (int) Wallet::sum('pending_balance');

        return $this->success([
            'total_users' => $totalUsers,
            'active_projects' => $activeProjects,
            'pending_project_approvals' => $pendingApprovals,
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
     * Suspend or reinstate user account (Endpoint #43).
     */
    public function suspendUser(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:suspend,reinstate'],
        ]);

        if ($request->action === 'suspend') {
            $user->update(['status' => UserStatus::SUSPENDED]);
            $user->tokens()->delete(); // Immediately revoke all active tokens

            return $this->success(new UserResource($user), 'User account suspended and active sessions terminated.');
        }

        $user->update(['status' => UserStatus::ACTIVE]);

        return $this->success(new UserResource($user), 'User account reinstated successfully.');
    }
}
