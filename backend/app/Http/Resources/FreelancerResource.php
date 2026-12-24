<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FreelancerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->workerProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'country' => $this->country,
            'bio' => $this->bio,
            'skills' => $this->skills ?? [],
            'experience' => $this->experience,
            'avatar' => $this->avatar,
            'professional_title' => $profile?->professional_title,
            'experience_level' => $profile?->experience_level,
            'portfolio_url' => $profile?->portfolio_url,
            'profile_photo' => $profile?->profile_photo,
            'profile_completion' => $profile?->profile_completion ?? 0,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
