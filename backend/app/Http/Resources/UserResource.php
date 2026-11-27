<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $wallet = $this->wallet;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role?->value ?? (string) $this->role,
            'status' => $this->status?->value ?? (string) $this->status,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'country' => $this->country,
            'bio' => $this->bio,
            'skills' => $this->skills ?? [],
            'experience' => $this->experience,
            'avatar' => $this->avatar,
            'wallet' => [
                'available_balance' => $wallet?->available_balance ?? 0,
                'pending_balance' => $wallet?->pending_balance ?? 0,
                'currency' => $wallet?->currency ?? 'BDT',
            ],
            'unread_notifications_count' => $this->unreadNotifications()->count(),
            'devices' => DeviceResource::collection($this->whenLoaded('devices')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
