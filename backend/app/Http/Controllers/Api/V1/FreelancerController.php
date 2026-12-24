<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountType;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\FreelancerResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FreelancerController extends Controller
{
    use ApiResponse;

    /**
     * Public directory of active workers/freelancers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('account_type', AccountType::WORKER)
            ->where('status', UserStatus::ACTIVE)
            ->with('workerProfile');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%")
                    ->orWhere('skills', 'like', "%{$search}%")
                    ->orWhere('experience', 'like', "%{$search}%")
                    ->orWhereHas('workerProfile', function ($profile) use ($search) {
                        $profile->where('professional_title', 'like', "%{$search}%")
                            ->orWhere('bio', 'like', "%{$search}%")
                            ->orWhere('experience_level', 'like', "%{$search}%");
                    });
            });
        }

        $freelancers = $query->latest()->paginate(12);

        return $this->success(
            FreelancerResource::collection($freelancers),
            'Freelancers retrieved successfully.',
            200,
            [
                'current_page' => $freelancers->currentPage(),
                'last_page' => $freelancers->lastPage(),
                'total' => $freelancers->total(),
                'per_page' => $freelancers->perPage(),
            ]
        );
    }
}
