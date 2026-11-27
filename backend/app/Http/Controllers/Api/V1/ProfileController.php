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
        $user = $request->user()->load(['devices', 'wallet']);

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
        $user->update($request->validated());

        return $this->success(
            new UserResource($user->fresh(['devices', 'wallet'])),
            'Profile updated successfully.'
        );
    }
}
