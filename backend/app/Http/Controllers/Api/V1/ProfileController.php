<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ApiResponse;

    /**
     * Return authenticated user profile with wallet summary & devices.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'devices',
            'wallet',
            'workerProfile',
            'employerProfile',
        ]);

        return $this->success(
            new UserResource($user),
            'Profile retrieved successfully.'
        );
    }

    /**
     * Update current user profile fields.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update($request->safe()->only([
            'name',
            'country',
            'bio',
            'skills',
            'experience',
            'avatar',
        ]));

        if ($user->isWorker()) {
            $user->workerProfile()->updateOrCreate([], $request->safe()->only([
                'professional_title',
                'bio',
                'country',
                'profile_photo',
                'experience_level',
                'portfolio_url',
            ]));
        } elseif ($user->isEmployer()) {
            $user->employerProfile()->updateOrCreate([], $request->safe()->only([
                'company_name',
                'company_website',
                'company_description',
                'industry',
                'country',
                'company_logo',
            ]));
        }

        return $this->success(
            new UserResource($user->fresh([
                'devices',
                'wallet',
                'workerProfile',
                'employerProfile',
            ])),
            'Profile updated successfully.'
        );
    }
}
