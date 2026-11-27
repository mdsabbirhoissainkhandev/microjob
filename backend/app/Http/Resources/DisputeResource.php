<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'assignment_id' => $this->assignment_id,
            'reason' => $this->reason,
            'description' => $this->description,
            'evidence_url' => $this->evidence_path ? Storage::url($this->evidence_path) : null,
            'status' => $this->status?->value ?? (string) $this->status,
            'freeze_reward' => (bool) $this->freeze_reward,
            'resolution' => $this->resolution?->value ?? (string) $this->resolution,
            'resolution_notes' => $this->resolution_notes,
            'opener' => new UserResource($this->whenLoaded('opener')),
            'resolver' => new UserResource($this->whenLoaded('resolver')),
            'resolved_at' => $this->resolved_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
