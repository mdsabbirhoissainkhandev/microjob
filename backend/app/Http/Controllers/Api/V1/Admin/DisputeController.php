<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DisputeResolution;
use App\Enums\DisputeStatus;
use App\Enums\RewardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResolveDisputeRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Dispute;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisputeController extends Controller
{
    use ApiResponse;

    /**
     * List disputes for admin review.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Dispute::with(['opener', 'project', 'assignment']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $disputes = $query->latest()->paginate(20);

        return $this->success(
            DisputeResource::collection($disputes),
            'Disputes retrieved successfully.'
        );
    }

    /**
     * Resolve dispute (release, refund, split, dismissed).
     */
    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): JsonResponse
    {
        if ($dispute->status === DisputeStatus::RESOLVED) {
            return $this->error('Dispute has already been resolved.', 422);
        }

        return DB::transaction(function () use ($dispute, $request) {
            $dispute->update([
                'status' => DisputeStatus::RESOLVED,
                'resolution' => $request->resolution,
                'resolution_notes' => $request->resolution_notes,
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
            ]);

            // If resolution releases reward, unfreeze it
            if ($request->resolution === DisputeResolution::RELEASE->value && $dispute->assignment?->reward) {
                $dispute->assignment->reward->update([
                    'status' => RewardStatus::APPROVED,
                ]);
            }

            return $this->success(
                new DisputeResource($dispute->fresh(['opener', 'resolver'])),
                'Dispute resolved successfully.'
            );
        });
    }
}
