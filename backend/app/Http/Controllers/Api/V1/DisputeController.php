<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DisputeStatus;
use App\Enums\RewardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dispute\StoreDisputeRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Assignment;
use App\Models\Dispute;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisputeController extends Controller
{
    use ApiResponse;

    /**
     * Open a dispute against a project or assignment (Endpoint #38).
     */
    public function store(StoreDisputeRequest $request): JsonResponse
    {
        $user = $request->user();
        $project = Project::findOrFail($request->project_id);

        $assignment = null;
        if ($request->assignment_id) {
            $assignment = Assignment::findOrFail($request->assignment_id);
            // Verify user is either owner or tester
            if ($assignment->tester_id !== $user->id && $project->owner_id !== $user->id && ! $user->isAdmin()) {
                return $this->error('Unauthorized to dispute this assignment.', 403);
            }
        } elseif ($project->owner_id !== $user->id && ! $user->isAdmin()) {
            return $this->error('Unauthorized to dispute this project.', 403);
        }

        return DB::transaction(function () use ($request, $user, $project, $assignment) {
            $evidencePath = null;
            if ($request->hasFile('evidence')) {
                $evidencePath = $request->file('evidence')->store('disputes', 'public');
            }

            $freeze = $request->boolean('freeze_reward', false);

            $dispute = Dispute::create([
                'project_id' => $project->id,
                'assignment_id' => $assignment?->id,
                'opened_by' => $user->id,
                'reason' => $request->reason,
                'description' => $request->description,
                'evidence_path' => $evidencePath,
                'status' => DisputeStatus::OPEN,
                'freeze_reward' => $freeze,
            ]);

            // Freeze reward if requested and exists
            if ($freeze && $assignment && $assignment->reward) {
                $assignment->reward->update([
                    'status' => RewardStatus::FROZEN,
                ]);
            }

            return $this->success(
                new DisputeResource($dispute->load('opener')),
                'Dispute opened successfully. Moderation will review shortly.',
                201
            );
        });
    }

    /**
     * List all disputes opened by or involving the current user (Endpoint #39).
     */
    public function mine(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $disputes = Dispute::where('opened_by', $userId)
            ->orWhereHas('project', fn ($q) => $q->where('owner_id', $userId))
            ->orWhereHas('assignment', fn ($q) => $q->where('tester_id', $userId))
            ->with(['opener', 'project'])
            ->latest()
            ->get();

        return $this->success(
            DisputeResource::collection($disputes),
            'My disputes retrieved successfully.'
        );
    }
}
