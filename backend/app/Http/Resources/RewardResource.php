<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RewardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'user_id' => $this->user_id,
            'amount' => $this->amount,
            'status' => $this->status?->value ?? (string) $this->status,
            'platform_fee' => $this->platform_fee,
            'net_amount' => $this->net_amount,
            'user' => new UserResource($this->whenLoaded('user')),
            'assignment' => new AssignmentResource($this->whenLoaded('assignment')),
            'released_at' => $this->released_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
