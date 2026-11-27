<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'requirements' => $this->requirements,
            'reward_per_tester' => $this->reward_per_tester,
            'max_testers' => $this->max_testers,
            'budget' => $this->budget,
            'duration_days' => $this->duration_days,
            'status' => $this->status?->value ?? (string) $this->status,
            'moderation_status' => $this->moderation_status,
            'moderation_notes' => $this->moderation_notes,
            'owner' => new UserResource($this->whenLoaded('owner')),
            'applicant_count' => $this->whenCounted('applications'),
            'accepted_count' => $this->whenCounted('assignments'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
