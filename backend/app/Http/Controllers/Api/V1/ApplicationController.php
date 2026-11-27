<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentDayStatus;
use App\Enums\AssignmentStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Application\ApplyProjectRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\AssignmentDay;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    use ApiResponse;

    /**
     * Apply to a project as a tester.
     */
    public function apply(ApplyProjectRequest $request, Project $project): JsonResponse
    {
        $user = $request->user();

        // 1. Verify project status is active
        if ($project->status !== ProjectStatus::ACTIVE) {
            return $this->error('This project is not currently accepting applications.', 422);
        }

        // 2. Block self-application
        if ($project->owner_id === $user->id) {
            return $this->error('Project owners cannot apply to their own projects.', 422);
        }

        // 3. Block duplicate application
        $alreadyApplied = Application::where('project_id', $project->id)
            ->where('tester_id', $user->id)
            ->exists();

        if ($alreadyApplied) {
            return $this->error('You have already applied to this project.', 422);
        }

        // 4. Verify slots remaining
        $acceptedCount = $project->assignments()
            ->whereIn('status', [AssignmentStatus::ACCEPTED, AssignmentStatus::ACTIVE])
            ->count();

        if ($acceptedCount >= $project->max_testers) {
            return $this->error('This project has reached its maximum tester capacity.', 422);
        }

        $application = Application::create([
            'project_id' => $project->id,
            'tester_id' => $user->id,
            'device_id' => $request->device_id,
            'message' => $request->message,
            'status' => ApplicationStatus::PENDING,
        ]);

        return $this->success(
            new ApplicationResource($application->load(['tester', 'device'])),
            'Application submitted successfully.',
            201
        );
    }

    /**
     * List all testing applications submitted by current user.
     */
    public function mine(Request $request): JsonResponse
    {
        $applications = Application::where('tester_id', $request->user()->id)
            ->with(['project.owner', 'device'])
            ->latest()
            ->get();

        return $this->success(
            ApplicationResource::collection($applications),
            'My applications retrieved successfully.'
        );
    }

    /**
     * Accept a tester application and create 14-day assignment schedule.
     */
    public function accept(Request $request, Application $application): JsonResponse
    {
        Gate::authorize('accept', $application);

        return DB::transaction(function () use ($application) {
            $project = Project::where('id', $application->project_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Verify slots
            $currentAccepted = Assignment::where('project_id', $project->id)
                ->whereIn('status', [AssignmentStatus::ACCEPTED, AssignmentStatus::ACTIVE])
                ->count();

            if ($currentAccepted >= $project->max_testers) {
                return $this->error('This project already has the maximum number of accepted testers.', 422);
            }

            // Update application status
            $application->update([
                'status' => ApplicationStatus::ACCEPTED,
            ]);

            // Create assignment
            $assignment = Assignment::create([
                'project_id' => $project->id,
                'tester_id' => $application->tester_id,
                'application_id' => $application->id,
                'status' => AssignmentStatus::ACCEPTED,
            ]);

            // Generate 14-day schedule
            $days = [];
            for ($day = 1; $day <= 14; $day++) {
                $days[] = [
                    'assignment_id' => $assignment->id,
                    'day_number' => $day,
                    'scheduled_date' => null, // Scheduled upon assignment start
                    'status' => AssignmentDayStatus::PENDING->value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            AssignmentDay::insert($days);

            return $this->success(
                new ApplicationResource($application->fresh(['tester', 'device'])),
                'Application accepted and 14-day testing schedule created.'
            );
        });
    }

    /**
     * Reject a tester application.
     */
    public function reject(Request $request, Application $application): JsonResponse
    {
        Gate::authorize('reject', $application);

        $application->update([
            'status' => ApplicationStatus::REJECTED,
        ]);

        return $this->success(
            new ApplicationResource($application),
            'Application rejected.'
        );
    }

    /**
     * Withdraw pending application by tester.
     */
    public function withdraw(Request $request, Application $application): JsonResponse
    {
        Gate::authorize('withdraw', $application);

        $application->update([
            'status' => ApplicationStatus::WITHDRAWN,
        ]);

        return $this->success(
            new ApplicationResource($application),
            'Application withdrawn successfully.'
        );
    }
}
