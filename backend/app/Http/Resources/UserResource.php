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
            'account_type' => $this->account_type?->value ?? (string) $this->account_type,
            'onboarding_status' => $this->onboarding_status?->value ?? (string) $this->onboarding_status,
            'role' => $this->role?->value ?? (string) $this->role,
            'status' => $this->status?->value ?? (string) $this->status,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'country' => $this->country,
            'bio' => $this->bio,
            'skills' => $this->skills ?? [],
            'experience' => $this->experience,
            'avatar' => $this->avatar,
            'worker_profile' => $this->whenLoaded('workerProfile', fn () => $this->workerProfile),
            'employer_profile' => $this->whenLoaded('employerProfile', fn () => $this->employerProfile),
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
