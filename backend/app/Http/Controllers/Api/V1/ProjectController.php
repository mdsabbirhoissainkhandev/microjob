<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    use ApiResponse;

    /**
     * Browse active projects in marketplace.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Project::query()
            ->where('status', ProjectStatus::ACTIVE)
            ->with('owner')
            ->withCount(['applications', 'assignments']);

        // Search in title and description
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category filter
        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        // Reward range filters (in poisha)
        if ($minReward = $request->query('reward_min')) {
            $query->where('reward_per_tester', '>=', (int) $minReward);
        }

        if ($maxReward = $request->query('reward_max')) {
            $query->where('reward_per_tester', '<=', (int) $maxReward);
        }

        // Duration filter
        if ($duration = $request->query('duration')) {
            $query->where('duration_days', (int) $duration);
        }

        $projects = $query->latest()->paginate(15);

        return $this->success(
            ProjectResource::collection($projects),
            'Marketplace projects retrieved successfully.',
            200,
            [
                'current_page' => $projects->currentPage(),
                'last_page' => $projects->lastPage(),
                'total' => $projects->total(),
                'per_page' => $projects->perPage(),
            ]
        );
    }

    /**
     * List all projects owned by authenticated user.
     */
    public function mine(Request $request): JsonResponse
    {
        $projects = Project::where('owner_id', $request->user()->id)
            ->withCount(['applications', 'assignments'])
            ->latest()
            ->get();

        return $this->success(
            ProjectResource::collection($projects),
            'My projects retrieved successfully.'
        );
    }

    /**
     * View full detail of a single project.
     */
    public function show(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $project->load('owner')->loadCount(['applications', 'assignments']);

        return $this->success(
            new ProjectResource($project),
            'Project retrieved successfully.'
        );
    }

    /**
     * Create a new testing project and submit it for moderation.
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['budget'] = $validated['reward_per_tester'] * $validated['max_testers'];
        $validated['owner_id'] = $request->user()->id;
        $validated['status'] = ProjectStatus::PENDING_APPROVAL;
        $validated['duration_days'] = 14;

        $project = Project::create($validated);

        return $this->success(
            new ProjectResource($project),
            'Project posted and submitted for approval.',
            201
        );
    }

    /**
     * Edit existing project while in draft or pending_funding status.
     */
    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $validated = $request->validated();

        $reward = $validated['reward_per_tester'] ?? $project->reward_per_tester;
        $testers = $validated['max_testers'] ?? $project->max_testers;
        $validated['budget'] = $reward * $testers;

        $project->update($validated);

        return $this->success(
            new ProjectResource($project),
            'Project updated successfully.'
        );
    }

    /**
     * Submit a draft project for moderation.
     */
    public function submit(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('submit', $project);

        $project->update([
            'status' => ProjectStatus::PENDING_APPROVAL,
        ]);

        return $this->success(
            new ProjectResource($project),
            'Project submitted for approval.'
        );
    }

    /**
     * Cancel an owned project.
     */
    public function cancel(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('cancel', $project);

        $project->update([
            'status' => ProjectStatus::CANCELLED,
        ]);

        return $this->success(
            new ProjectResource($project),
            'Project cancelled successfully.'
        );
    }

    /**
     * List all tester applications for a specific owned project.
     */
    public function applicants(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('viewApplicants', $project);

        $applications = $project->applications()
            ->with(['tester.devices', 'device'])
            ->latest()
            ->get();

        return $this->success(
            ApplicationResource::collection($applications),
            'Applicants retrieved successfully.'
        );
    }
}
