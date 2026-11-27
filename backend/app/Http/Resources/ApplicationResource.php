<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'tester_id' => $this->tester_id,
            'message' => $this->message,
            'status' => $this->status?->value ?? (string) $this->status,
            'tester' => new UserResource($this->whenLoaded('tester')),
            'device' => new DeviceResource($this->whenLoaded('device')),
            'project' => new ProjectResource($this->whenLoaded('project')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
