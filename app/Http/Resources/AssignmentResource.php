<?php

namespace App\Http\Resources;

use App\Enums\AssignmentDayStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $days = $this->days;
        $approvedDaysCount = $days->where('status', AssignmentDayStatus::APPROVED)->count();
        $submittedDaysCount = $days->where('status', AssignmentDayStatus::SUBMITTED)->count();

        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'tester_id' => $this->tester_id,
            'status' => $this->status?->value ?? (string) $this->status,
            'start_date' => $this->start_date?->toISOString(),
            'end_date' => $this->end_date?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'progress' => [
                'total_days' => 14,
                'approved_days' => $approvedDaysCount,
                'submitted_days' => $submittedDaysCount,
                'is_completable' => $approvedDaysCount === 14,
            ],
            'project' => new ProjectResource($this->whenLoaded('project')),
            'tester' => new UserResource($this->whenLoaded('tester')),
            'days' => AssignmentDayResource::collection($this->whenLoaded('days')),
            'bugs' => BugReportResource::collection($this->whenLoaded('bugs')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
