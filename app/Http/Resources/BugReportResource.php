<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class BugReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'title' => $this->title,
            'description' => $this->description,
            'severity' => $this->severity?->value ?? (string) $this->severity,
            'steps_to_reproduce' => $this->steps_to_reproduce,
            'evidence_url' => $this->evidence_path ? Storage::url($this->evidence_path) : null,
            'status' => $this->status?->value ?? (string) $this->status,
            'tester' => new UserResource($this->whenLoaded('tester')),
            'reviewed_by' => new UserResource($this->whenLoaded('reviewer')),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'review_comment' => $this->review_comment,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
