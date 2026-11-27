<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AssignmentDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'day_number' => $this->day_number,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'status' => $this->status?->value ?? (string) $this->status,
            'screenshot_url' => $this->screenshot_path ? Storage::url($this->screenshot_path) : null,
            'feedback' => $this->feedback,
            'reviewed_by' => new UserResource($this->whenLoaded('reviewer')),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'review_feedback' => $this->review_feedback,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
